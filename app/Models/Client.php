<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\{Database,AdminAuth,AccessDenied};
use PDO;
final class Client {
 public const STATUSES=['active'=>'Ativo','inactive'=>'Inativo'];
 public static function ref(int $id):string{return 'CLI-'.str_pad((string)$id,5,'0',STR_PAD_LEFT);}
 public static function actor(string $permission):array{
  $a=AdminAuth::user(true);if(!$a||!AdminAuth::can($permission))throw new AccessDenied('Permissão insuficiente.');return $a;
 }
 public static function field(array $data,string $key,int $max,bool $required=false,bool $multi=false):string{
  $v=$data[$key]??'';if(!is_string($v)||!mb_check_encoding($v,'UTF-8'))throw new \InvalidArgumentException('Campo inválido.');
  $v=trim($v);if(($required&&$v==='')||mb_strlen($v)>$max||preg_match($multi?'/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/':'/[\x00-\x1F\x7F]/',$v))throw new \InvalidArgumentException('Confira os campos e os limites de caracteres.');
  return $v;
 }
 private static function data(array $d):array{
  $name=self::field($d,'name',120,true);$company=self::field($d,'company',160);$email=strtolower(self::field($d,'email',254));$phone=self::field($d,'phone',35);$key=preg_replace('/\D/','',$phone);
  if(mb_strlen($name)<2||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL)))throw new \InvalidArgumentException('Informe nome e e-mail válido, quando preenchido.');
  if($phone!==''&&(!preg_match('/^\+?[0-9() .-]+$/D',$phone)||!preg_match('/^[1-9][0-9]{7,14}$/D',$key)))throw new \InvalidArgumentException('Informe telefone com 8 a 15 dígitos.');
  if($email===''&&$phone==='')throw new \InvalidArgumentException('Informe ao menos um e-mail ou telefone.');
  $doc=self::field($d,'document',20);if($doc!==''&&(!preg_match('/^[0-9.\/\-]+$/D',$doc)||!in_array(strlen(preg_replace('/\D/','',$doc)),[11,14],true)))throw new \InvalidArgumentException('Informe CPF/CNPJ com 11 ou 14 dígitos, ou deixe em branco.');
  $doc=preg_replace('/\D/','',$doc);$notes=self::field($d,'notes',3000,false,true);
  return ['name'=>$name,'company'=>$company,'email'=>$email?:null,'phone'=>$phone,'phone_key'=>$key,'document'=>$doc,'notes'=>$notes];
 }
 public static function find(int $id):?array{
  $s=Database::pdo()->prepare('SELECT * FROM clients WHERE id=?');$s->execute([$id]);return $s->fetch()?:null;
 }
 public static function forLead(int $id):?array{
  $s=Database::pdo()->prepare('SELECT c.* FROM clients c JOIN client_leads cl ON cl.client_id=c.id WHERE cl.lead_id=?');$s->execute([$id]);return $s->fetch()?:null;
 }
 public static function eligible(int $id):bool{
  $s=Database::pdo()->prepare("SELECT id FROM leads WHERE id=? AND (status='won' OR EXISTS(SELECT 1 FROM proposals WHERE lead_id=leads.id AND status='accepted'))");$s->execute([$id]);return $s->fetchColumn()!==false;
 }
 public static function matches(array $data,int $except=0):array{
  $email=trim((string)($data['email']??''));$phone=preg_replace('/\D/','',(string)($data['phone']??''));$doc=preg_replace('/\D/','',(string)($data['document']??''));
  $s=Database::pdo()->prepare("SELECT id,name,company,email,phone,status FROM clients WHERE id<>? AND ((?<>'' AND email=?) OR (?<>'' AND phone_key=?) OR (?<>'' AND document=?)) ORDER BY name,id LIMIT 30");
  $s->execute([$except,$email,$email,$phone,$phone,$doc,$doc]);return $s->fetchAll();
 }
 private static function history(PDO $db,int $id,array $a,string $text):void{
  $s=$db->prepare('INSERT INTO client_history(client_id,actor_id,actor_name,description) VALUES (?,?,?,?)');$s->execute([$id,$a['id'],$a['name'],$text]);
 }
 public static function save(int $id,int $revision,int $leadId,array $d):int{
  $v=self::data($d);return Database::write(static function(PDO $db)use($id,$revision,$leadId,$v):int{
   $a=self::actor('clients.manage');$old=$id?self::find($id):null;
   if($id&&(!$old||(int)$old['revision']!==$revision))throw new \InvalidArgumentException('Registro alterado ou inexistente. Recarregue a página.');
   if($id&&$leadId)throw new \InvalidArgumentException('Vínculo inválido.');
   if(self::matches($v,$id))throw new \InvalidArgumentException('Já existe cliente com esse e-mail, telefone ou documento. Consulte a lista e vincule o cadastro existente.');
   if($leadId&&(!self::eligible($leadId)||self::forLead($leadId)))throw new \InvalidArgumentException('O lead não está convertido ou já está vinculado a um cliente.');
   if($old){
    $s=$db->prepare('UPDATE clients SET name=?,company=?,email=?,phone=?,phone_key=?,document=?,notes=?,revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?');$s->execute([...array_values($v),$id]);
    if(strtolower((string)$old['email'])!==strtolower((string)$v['email'])){PortalAccount::revoke($db,$id);self::history($db,$id,$a,'Portal: acesso revogado por alteração de e-mail.');}
    self::history($db,$id,$a,'Dados cadastrais atualizados.');
   }else{
    $s=$db->prepare('INSERT INTO clients(name,company,email,phone,phone_key,document,notes,created_by) VALUES (?,?,?,?,?,?,?,?)');$s->execute([...array_values($v),$a['id']]);$id=(int)$db->lastInsertId();self::history($db,$id,$a,'Cliente cadastrado.');
   }
   if($leadId)self::linkInside($db,$id,$leadId,$a);
   return $id;
  });
 }
 private static function linkInside(PDO $db,int $id,int $leadId,array $a):void{
  $c=self::find($id);
  if(!$c||$c['status']!=='active'||!self::eligible($leadId)||self::forLead($leadId))throw new \InvalidArgumentException('Selecione um cliente ativo e um lead convertido ainda não vinculado.');
  $s=$db->prepare('INSERT INTO client_leads(client_id,lead_id,actor_id) VALUES (?,?,?)');$s->execute([$id,$leadId,$a['id']]);
  self::history($db,$id,$a,'Lead '.Lead::reference($leadId).' vinculado.');
  $s=$db->prepare("INSERT INTO lead_history(lead_id,actor_id,actor_name,event_type,description) VALUES (?,?,?,'note',?)");$s->execute([$leadId,$a['id'],$a['name'],'Vinculado ao cliente '.self::ref($id).'.']);
  $s=$db->prepare('UPDATE leads SET revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?');$s->execute([$leadId]);
 }
 public static function link(int $id,int $leadId):void{Database::write(static function(PDO $db)use($id,$leadId):void{self::linkInside($db,$id,$leadId,self::actor('clients.manage'));});}
 public static function status(int $id,int $revision,string $status):void{
  Database::write(static function(PDO $db)use($id,$revision,$status):void{
   $a=self::actor('clients.manage');$c=self::find($id);
   if(!$c||(int)$c['revision']!==$revision||!isset(self::STATUSES[$status])||$c['status']===$status)throw new \InvalidArgumentException('Ação inválida ou desatualizada.');
   if($status==='inactive'){
    $s=$db->prepare("SELECT id FROM contracts WHERE client_id=? AND status IN ('draft','active') LIMIT 1");$s->execute([$id]);if($s->fetchColumn()!==false)throw new \InvalidArgumentException('Conclua ou cancele os contratos em aberto antes de inativar o cliente.');
   }
   if($status==='inactive')PortalAccount::revoke($db,$id);
   $s=$db->prepare('UPDATE clients SET status=?,revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?');$s->execute([$status,$id]);self::history($db,$id,$a,'Situação: '.self::STATUSES[$status].'.');
  });
 }
 public static function leads(int $id):array{$s=Database::pdo()->prepare('SELECT l.id,l.name,l.company,l.status FROM leads l JOIN client_leads cl ON cl.lead_id=l.id WHERE cl.client_id=? ORDER BY l.id DESC');$s->execute([$id]);return $s->fetchAll();}
 public static function historyRows(string $kind,int $id,int $page):array{
  if(!in_array($kind,['client','contract'],true))throw new \LogicException('Histórico inválido.');
  $db=Database::pdo();$s=$db->prepare("SELECT COUNT(*) FROM {$kind}_history WHERE {$kind}_id=?");$s->execute([$id]);$total=(int)$s->fetchColumn();$pages=max(1,(int)ceil($total/20));$page=max(1,min($page,$pages));$offset=($page-1)*20;
  $s=$db->prepare("SELECT * FROM {$kind}_history WHERE {$kind}_id=? ORDER BY id DESC LIMIT 20 OFFSET ".$offset);$s->execute([$id]);return ['items'=>$s->fetchAll(),'page'=>$page,'pages'=>$pages,'total'=>$total];
 }
 public static function like(string $q):string{return '%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';}
 public static function listing(string $q,string $status,int $page):array{
  $w=[];$args=[];if($q!==''){$like=self::like($q);$w[]="(name LIKE ? ESCAPE '!' OR company LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!' OR phone LIKE ? ESCAPE '!' OR document LIKE ? ESCAPE '!' OR CONCAT('CLI-',LPAD(id,GREATEST(5,LENGTH(id)),0))=?)";$args=[$like,$like,$like,$like,$like,strtoupper($q)];}
  if(isset(self::STATUSES[$status])){$w[]='status=?';$args[]=$status;}
  return self::paginate('clients','*',$w,$args,$page,'id DESC');
 }
 public static function paginate(string $from,string $fields,array $w,array $args,int $page,string $order):array{
  $db=Database::pdo();$where=$w?' WHERE '.implode(' AND ',$w):'';$s=$db->prepare('SELECT COUNT(*) FROM '.$from.$where);$s->execute($args);$total=(int)$s->fetchColumn();$pages=max(1,(int)ceil($total/15));$page=max(1,min($page,$pages));$offset=($page-1)*15;
  $s=$db->prepare('SELECT '.$fields.' FROM '.$from.$where.' ORDER BY '.$order.' LIMIT 15 OFFSET '.$offset);$s->execute($args);return ['items'=>$s->fetchAll(),'total'=>$total,'page'=>$page,'pages'=>$pages];
 }
 public static function stats():array{$out=['active'=>0,'inactive'=>0];foreach(Database::pdo()->query('SELECT status,COUNT(*) AS n FROM clients GROUP BY status') as $r)$out[$r['status']]=(int)$r['n'];return $out;}
}
