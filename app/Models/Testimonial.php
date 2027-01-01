<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\{Database,PortalAuth,AccessDenied};
use PDO;
final class Testimonial{
 public const STATUSES=['pending'=>'Aguardando aprovação','published'=>'Publicado','hidden'=>'Oculto','withdrawn'=>'Retirado pelo cliente'];
 private static function exec(PDO $db,string $sql,array $args=[]):void{$s=$db->prepare($sql);$s->execute($args);}
 private static function event(PDO $db,int $client,?array $actor,string $description):void{
  self::exec($db,'INSERT INTO client_history(client_id,actor_id,actor_name,description) VALUES (?,?,?,?)',[$client,$actor['id']??null,$actor['name']??'Cliente (Portal)',$description]);
 }
 private static function portal():array{$a=PortalAuth::user(true);if(!$a)throw new AccessDenied('Sessão do cliente indisponível. Entre novamente.');return $a;}
 public static function forClient(int $client):?array{
  $s=Database::pdo()->prepare('SELECT * FROM client_testimonials WHERE client_id=?');$s->execute([$client]);return $s->fetch()?:null;
 }
 private static function revision(array $d):int{
  $v=$d['revision']??null;
  if(!is_string($v)||!preg_match('/^(0|[1-9][0-9]{0,9})$/D',$v))throw new \InvalidArgumentException('Avaliação desatualizada. Atualize a página.');
  return (int)$v;
 }
 public static function save(array $d):void{
  $name=Client::field($d,'public_name',120,true);$company=Client::field($d,'public_company',160);
  $text=Client::field($d,'testimonial',800,true,true);$rating=$d['rating']??null;
  if(mb_strlen($name)<2||mb_strlen($text)<10||!is_string($rating)||!preg_match('/^[1-5]$/D',$rating))throw new \InvalidArgumentException('Informe um nome com pelo menos 2 caracteres, uma nota de 1 a 5 e um depoimento de 10 a 800 caracteres.');
  if(($d['consent']??null)!=='1')throw new \InvalidArgumentException('Autorize a publicação das informações que você escolheu informar.');
  $rev=self::revision($d);
  Database::write(static function(PDO $db)use($name,$company,$text,$rating,$rev):void{
   $a=self::portal();$id=(int)$a['client_id'];$old=self::forClient($id);
   if(($old?(int)$old['revision']:0)!==$rev)throw new \InvalidArgumentException('Sua avaliação foi alterada. Confira a versão atual antes de reenviar.');
   if($old){
    self::exec($db,"UPDATE client_testimonials SET public_name=?,public_company=?,rating=?,testimonial=?,status='pending',consented_at=UTC_TIMESTAMP(),moderated_by=NULL,moderated_at=NULL,revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE client_id=?",[$name,$company,(int)$rating,$text,$id]);
   }else{
    self::exec($db,"INSERT INTO client_testimonials(client_id,public_name,public_company,rating,testimonial,consented_at) VALUES (?,?,?,?,?,UTC_TIMESTAMP())",[$id,$name,$company,(int)$rating,$text]);
   }
   self::event($db,$id,null,'Avaliação enviada pelo Portal do Cliente; aguardando moderação.');
  });
 }
 public static function withdraw(array $d):void{
  $rev=self::revision($d);if(($d['confirm']??null)!=='1')throw new \InvalidArgumentException('Confirme a retirada da avaliação.');
  Database::write(static function(PDO $db)use($rev):void{
   $a=self::portal();$id=(int)$a['client_id'];$old=self::forClient($id);
   if(!$old||(int)$old['revision']!==$rev||$old['status']==='withdrawn')throw new \InvalidArgumentException('Avaliação indisponível ou desatualizada.');
   self::exec($db,"UPDATE client_testimonials SET public_name='',public_company='',rating=NULL,testimonial='',status='withdrawn',consented_at=NULL,moderated_by=NULL,moderated_at=NULL,revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE client_id=?",[$id]);
   self::event($db,$id,null,'Cliente retirou o consentimento; conteúdo da avaliação removido.');
  });
 }
 public static function publicRows():array{
  return Database::pdo()->query("SELECT public_name,public_company,rating,testimonial FROM client_testimonials WHERE status='published' AND consented_at IS NOT NULL AND rating BETWEEN 1 AND 5 AND testimonial<>'' AND public_name<>'' ORDER BY sort_order ASC,moderated_at DESC,id DESC")->fetchAll();
 }
 public static function stats():array{
  $out=array_fill_keys(array_keys(self::STATUSES),0);
  foreach(Database::pdo()->query('SELECT status,COUNT(*) AS total FROM client_testimonials GROUP BY status')->fetchAll() as $row)$out[$row['status']]=(int)$row['total'];
  return $out;
 }
 public static function listing(string $q,string $status,string $rating,int $page):array{
  $w=[];$args=[];
  if($q!==''){$l=Client::like($q);$w[]="(t.public_name LIKE ? ESCAPE '!' OR t.public_company LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR c.company LIKE ? ESCAPE '!')";$args=[$l,$l,$l,$l];}
  if(isset(self::STATUSES[$status])){$w[]='t.status=?';$args[]=$status;}
  if(preg_match('/^[1-5]$/D',$rating)){$w[]='t.rating=?';$args[]=(int)$rating;}
  return Client::paginate('client_testimonials t JOIN clients c ON c.id=t.client_id','t.*,c.name AS client_name,c.company AS client_company',$w,$args,$page,"CASE WHEN t.status='pending' THEN 0 ELSE 1 END,t.updated_at DESC,t.id DESC");
 }
 public static function moderate(int $id,array $d):void{
  $rev=self::revision($d);$action=$d['action']??null;
  if(!in_array($action,['publish','hide'],true))throw new \InvalidArgumentException('Ação inválida.');
  $order=$d['sort_order']??null;
  if($action==='publish'&&(!is_string($order)||!preg_match('/^(0|[1-9][0-9]{0,3})$/D',$order)))throw new \InvalidArgumentException('Informe uma ordem de 0 a 9999.');
  Database::write(static function(PDO $db)use($id,$rev,$action,$order):void{
   $a=Client::actor('testimonials.manage');$s=$db->prepare('SELECT * FROM client_testimonials WHERE id=?');$s->execute([$id]);$r=$s->fetch();
   if(!$r||(int)$r['revision']!==$rev||$r['status']==='withdrawn'||$r['consented_at']===null||$r['rating']===null)throw new \InvalidArgumentException('Avaliação indisponível, sem autorização ou desatualizada.');
   if($action==='hide'&&$r['status']==='hidden')throw new \InvalidArgumentException('Esta avaliação já está oculta.');
   $status=$action==='publish'?'published':'hidden';$sort=$action==='publish'?(int)$order:(int)$r['sort_order'];
   self::exec($db,'UPDATE client_testimonials SET status=?,sort_order=?,moderated_by=?,moderated_at=UTC_TIMESTAMP(),revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?',[$status,$sort,$a['id'],$id]);
   self::event($db,(int)$r['client_id'],$a,$status==='published'?'Avaliação publicada/ordem atualizada no site.':'Avaliação ocultada do site.');
  });
 }
 public static function initials(string $name):string{
  $parts=preg_split('/\s+/u',trim($name),-1,PREG_SPLIT_NO_EMPTY)?:[];
  if(!$parts)return '?';
  return mb_strtoupper(mb_substr($parts[0],0,1).(count($parts)>1?mb_substr($parts[count($parts)-1],0,1):''),'UTF-8');
 }
}
