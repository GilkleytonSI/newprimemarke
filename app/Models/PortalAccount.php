<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\{Database,PortalAuth};
use PDO;
final class PortalAccount{
 private const DUMMY='$2y$10$PQG6Q8qggmPTl3RTSaHRUeImNE.OIn2Bq5Vg5cQ70Ma/Zs/rkOuBe';
 public static function find(int $id):?array{
  $s=Database::pdo()->prepare('SELECT a.*,c.name,c.company,c.email AS client_email,c.status AS client_status FROM portal_accounts a JOIN clients c ON c.id=a.client_id WHERE a.client_id=?');$s->execute([$id]);return $s->fetch()?:null;
 }
 public static function usable(array $a):bool{return (bool)$a['enabled']&&$a['password_hash']!==null&&$a['client_status']==='active'&&strtolower((string)$a['client_email'])===strtolower($a['email']);}
 public static function summary(int $id):?array{
  $a=self::find($id);if(!$a)return null;
  return ['email'=>$a['email'],'enabled'=>self::usable($a),'invite_expires_at'=>$a['invite_expires_at'],'pending'=>$a['invite_hash']!==null&&$a['invite_expires_at']&&$a['invite_expires_at']>gmdate('Y-m-d H:i:s'),'last_login_at'=>$a['last_login_at']];
 }
 private static function history(PDO $db,int $id,?array $a,string $text,string $name='Cliente'):void{
  $s=$db->prepare('INSERT INTO client_history(client_id,actor_id,actor_name,description) VALUES (?,?,?,?)');$s->execute([$id,$a['id']??null,$a['name']??$name,$text]);
 }
 public static function invite(int $id):string{
  return Database::write(static function(PDO $db)use($id):string{
   $admin=Client::actor('portal.manage');$c=Client::find($id);
   if(!$c||$c['status']!=='active'||!filter_var($c['email'],FILTER_VALIDATE_EMAIL))throw new \InvalidArgumentException('Cadastre um e-mail válido em um cliente ativo.');
   $email=strtolower($c['email']);$token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);
   $s=$db->prepare('SELECT client_id FROM portal_accounts WHERE email=? AND client_id<>?');$s->execute([$email,$id]);if($s->fetchColumn()!==false)throw new \InvalidArgumentException('O e-mail está vinculado a outra conta do portal. Desative/corrija esse vínculo antes de continuar.');
   if(self::find($id)){
    $s=$db->prepare('UPDATE portal_accounts SET email=?,enabled=0,password_hash=NULL,invite_hash=?,invite_expires_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 48 HOUR),session_version=session_version+1,updated_at=UTC_TIMESTAMP() WHERE client_id=?');$s->execute([$email,$hash,$id]);
   }else{$s=$db->prepare('INSERT INTO portal_accounts(client_id,email,invite_hash,invite_expires_at) VALUES (?,?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 48 HOUR))');$s->execute([$id,$email,$hash]);}
   self::history($db,$id,$admin,'Portal: convite de ativação/redefinição gerado (48 horas). Sessões anteriores revogadas.');return $token;
  });
 }
 public static function revoke(PDO $db,int $id):void{
  $s=$db->prepare('UPDATE portal_accounts SET email=NULL,enabled=0,password_hash=NULL,invite_hash=NULL,invite_expires_at=NULL,session_version=session_version+1,updated_at=UTC_TIMESTAMP() WHERE client_id=?');$s->execute([$id]);
 }
 public static function disable(int $id):void{
  Database::write(static function(PDO $db)use($id):void{$a=Client::actor('portal.manage');if(!self::find($id))throw new \InvalidArgumentException('Conta não encontrada.');self::revoke($db,$id);self::history($db,$id,$a,'Portal: acesso desativado e sessões revogadas.');});
 }
 private static function validToken(string $token):?array{
  if(!preg_match('/^[a-f0-9]{64}$/D',$token))return null;
  $s=Database::pdo()->prepare("SELECT a.client_id,a.email,c.name FROM portal_accounts a JOIN clients c ON c.id=a.client_id WHERE a.invite_hash=? AND a.invite_expires_at>UTC_TIMESTAMP() AND c.status='active' AND a.email=c.email");$s->execute([hash('sha256',$token)]);return $s->fetch()?:null;
 }
 public static function inviteValid(string $token):bool{return self::validToken($token)!==null;}
 private static function password(array $d):string{
  $v=$d['password']??null;$confirm=$d['password_confirmation']??null;
  if(!is_string($v)||!is_string($confirm)||!mb_check_encoding($v,'UTF-8')||strlen($v)>72||mb_strlen($v)<8||strpos($v,"\0")!==false||$v!==$confirm)throw new \InvalidArgumentException('Informe e confirme uma senha de 8 caracteres ou mais (até 72 bytes).');
  return password_hash($v,PASSWORD_DEFAULT);
 }
 public static function activate(string $token,array $d):void{
  if(!self::inviteValid($token))throw new \InvalidArgumentException('Convite inválido ou expirado. Solicite outro à PrimeMarke.');
  $hash=self::password($d);
  Database::write(static function(PDO $db)use($token,$hash):void{
   $a=self::validToken($token);if(!$a)throw new \InvalidArgumentException('Convite inválido ou expirado. Solicite outro à PrimeMarke.');
   $s=$db->prepare('UPDATE portal_accounts SET password_hash=?,enabled=1,invite_hash=NULL,invite_expires_at=NULL,session_version=session_version+1,updated_at=UTC_TIMESTAMP() WHERE client_id=?');$s->execute([$hash,$a['client_id']]);self::history($db,(int)$a['client_id'],null,'Portal: senha definida pelo cliente.',$a['name']);
  });
 }
 /** One serialized attempt per request; same generic refusal for invalid or locked accounts. */
 public static function authenticate(string $email,string $password,string $ip):?array{
  $email=strtolower(trim($email));if(strlen($email)>254||strlen($password)>72||!filter_var($email,FILTER_VALIDATE_EMAIL)||strpos($password,"\0")!==false)return null;
  return Database::write(static function(PDO $db)use($email,$password,$ip):?array{
   $keys=[hash('sha256','portal-mail:'.$email)=>5,hash('sha256','portal-ip:'.$ip)=>25];
   $db->exec('DELETE FROM portal_login_limits WHERE expires_at<=UTC_TIMESTAMP()');
   foreach($keys as $key=>$max){$s=$db->prepare('SELECT attempts FROM portal_login_limits WHERE scope_key=?');$s->execute([$key]);if((int)$s->fetchColumn()>=$max)return null;}
   $s=$db->prepare('SELECT a.*,c.name,c.company,c.email AS client_email,c.status AS client_status FROM portal_accounts a JOIN clients c ON c.id=a.client_id WHERE a.email=?');$s->execute([$email]);$a=$s->fetch();
   $valid=password_verify($password,$a['password_hash']??self::DUMMY);
   if(!$a||!self::usable($a)||!$valid){
    foreach($keys as $key=>$max){$s=$db->prepare('INSERT INTO portal_login_limits(scope_key,attempts,expires_at) VALUES (?,1,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE)) ON DUPLICATE KEY UPDATE attempts=attempts+1');$s->execute([$key]);}return null;
   }
   $s=$db->prepare('DELETE FROM portal_login_limits WHERE scope_key=?');$s->execute([hash('sha256','portal-mail:'.$email)]);
   $s=$db->prepare('UPDATE portal_accounts SET last_login_at=UTC_TIMESTAMP() WHERE client_id=?');$s->execute([$a['client_id']]);return $a;
  });
 }
 public static function changePassword(array $d):void{
  $old=$d['current_password']??null;if(!is_string($old)||strlen($old)>72)throw new \InvalidArgumentException('Senha atual inválida.');$hash=self::password($d);
  Database::write(static function(PDO $db)use($old,$hash):void{
   $a=PortalAuth::user(true);if(!$a||!password_verify($old,$a['password_hash']))throw new \InvalidArgumentException('Senha atual inválida.');
   $s=$db->prepare('UPDATE portal_accounts SET password_hash=?,session_version=session_version+1,updated_at=UTC_TIMESTAMP() WHERE client_id=?');$s->execute([$hash,$a['client_id']]);self::history($db,(int)$a['client_id'],null,'Portal: senha alterada pelo cliente.',$a['name']);
  });
 }
}
