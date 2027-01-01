<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\{Database,PortalAuth,SupportFile};
use PDO;
final class SupportTicket{
 public const CATEGORIES=['support'=>'Suporte técnico','materials'=>'Materiais e informações','adjustment'=>'Ajustes no projeto','question'=>'Dúvida','other'=>'Outros'];
 public const PRIORITIES=['low'=>'Baixa','normal'=>'Normal','high'=>'Alta','urgent'=>'Urgente'];
 public const STATUSES=['open'=>'Aberta','in_progress'=>'Em atendimento','waiting_client'=>'Aguardando cliente','waiting_team'=>'Aguardando equipe','resolved'=>'Resolvida','closed'=>'Encerrada'];
 public static function ref(int $id):string{return 'SOL-'.str_pad((string)$id,5,'0',STR_PAD_LEFT);}
 private static function actor(?int $cid):array{
  if($cid===null){$a=Client::actor('support.manage');return ['side'=>'staff','id'=>$a['id'],'name'=>$a['name']];}
  $a=PortalAuth::user(true);if(!$a||(int)$a['client_id']!==$cid)throw new \InvalidArgumentException('Sessão encerrada. Entre novamente.');
  return ['side'=>'client','id'=>null,'name'=>$a['name']];
 }
 private static function from():string{return 'support_tickets s JOIN clients c ON c.id=s.client_id LEFT JOIN work_projects p ON p.id=s.project_id LEFT JOIN portal_projects pp ON pp.project_id=p.id LEFT JOIN users u ON u.id=s.assigned_to';}
 private static function visible():string{return '(s.project_id IS NULL OR pp.visible=1)';}
 private static function unreadExpr(bool $portal):string{
  $side=$portal?'staff':'client';$marker=$portal?'client_read_id':'staff_read_id';
  return "EXISTS(SELECT 1 FROM support_messages m WHERE m.ticket_id=s.id AND m.side='$side' AND m.kind<>'internal' AND m.id>s.$marker)";
 }
 public static function find(int $id,?int $cid=null):?array{
  $w='s.id=?';$args=[$id];if($cid!==null){$w.=' AND s.client_id=? AND '.self::visible();$args[]=$cid;}
  $s=Database::pdo()->prepare('SELECT s.*,c.name AS client_name,c.company AS client_company,c.status AS client_status,p.title AS project_title,COALESCE(pp.visible,0) AS project_visible,u.name AS assigned_name,u.active AS assigned_active FROM '.self::from().' WHERE '.$w);$s->execute($args);return $s->fetch()?:null;
 }
 public static function clients(string $q,int $page):array{
  $w=["status='active'"];$args=[];if($q!==''){$l=Client::like($q);$w[]="(name LIKE ? ESCAPE '!' OR company LIKE ? ESCAPE '!')";$args=[$l,$l];}
  return Client::paginate('clients','id,name,company',$w,$args,$page,'name,id');
 }
 public static function projects(int $cid,string $q='',int $page=1):array{
  $w=['t.client_id=?','pp.visible=1'];$args=[$cid];if($q!==''){$w[]="p.title LIKE ? ESCAPE '!'";$args[]=Client::like($q);}
  return Client::paginate('work_projects p JOIN contracts t ON t.id=p.contract_id JOIN portal_projects pp ON pp.project_id=p.id','p.id,p.title,p.status',$w,$args,$page,'p.id DESC');
 }
 public static function projectAllowed(int $pid,int $cid):bool{return $pid===0||PortalProject::find($pid,$cid)!==null;}
 public static function staff():array{return Database::pdo()->query("SELECT id,name,active FROM users WHERE role IN ('superadmin','admin') ORDER BY active DESC,name")->fetchAll();}
 private static function assignment(array $d):?int{
  $v=Client::field($d,'assigned_to',18);if($v==='')return null;
  if(!preg_match('/^[1-9][0-9]{0,17}$/D',$v))throw new \InvalidArgumentException('Responsável inválido.');
  $s=Database::pdo()->prepare("SELECT id FROM users WHERE id=? AND active=1 AND role IN ('superadmin','admin')");$s->execute([(int)$v]);if(!$s->fetchColumn())throw new \InvalidArgumentException('Selecione um administrador ativo.');return (int)$v;
 }
 private static function date(array $d):?string{
  $v=Client::field($d,'due_date',10);if($v==='')return null;$dt=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$dt||$dt->format('Y-m-d')!==$v||$v<'1000-01-01')throw new \InvalidArgumentException('Prazo inválido.');return $v;
 }
 private static function writeMessage(PDO $db,int $id,array $a,string $kind,string $body,?array $file,?string &$stored):int{
  $s=$db->prepare('INSERT INTO support_messages(ticket_id,side,kind,author_user_id,author_name,body) VALUES (?,?,?,?,?,?)');$s->execute([$id,$a['side'],$kind,$a['id'],$a['name'],$body]);$mid=(int)$db->lastInsertId();
  if($file){$stored=SupportFile::move($file);$s=$db->prepare('INSERT INTO support_attachments(message_id,original_name,storage_name,mime,size_bytes,sha256) VALUES (?,?,?,?,?,?)');$s->execute([$mid,$file['name'],$file['storage'],$file['mime'],$file['size'],$file['hash']]);}
  return $mid;
 }
 private static function advance(PDO $db,int $id,array $a,int $mid):void{
  $marker=$a['side']==='client'?'client_read_id':'staff_read_id';
  $s=$db->prepare("UPDATE support_tickets SET $marker=GREATEST($marker,?),revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?");$s->execute([$mid,$id]);
 }
 private static function checkTicket(int $id,int $rev,?int $cid):array{
  $t=self::find($id,$cid);if(!$t||(int)$t['revision']!==$rev)throw new \InvalidArgumentException('Solicitação alterada ou indisponível. Atualize a página.');
  if($t['status']==='closed')throw new \InvalidArgumentException('Solicitação encerrada. Abra outra solicitação para um novo atendimento.');return $t;
 }
 public static function open(?int $portalCid,int $cid,int $pid,array $d,?array $upload):int{
  $subject=Client::field($d,'subject',160,true);$category=Client::field($d,'category',20,true);$priority=Client::field($d,'priority',20,true);$body=Client::field($d,'body',4000,true,true);
  if(!isset(self::CATEGORIES[$category],self::PRIORITIES[$priority]))throw new \InvalidArgumentException('Categoria ou prioridade inválida.');
  $file=SupportFile::inspect($upload);$stored=null;
  try{return Database::write(static function(PDO $db)use($portalCid,$cid,$pid,$subject,$category,$priority,$body,$file,$d,&$stored):int{
   $a=self::actor($portalCid);$c=Client::find($cid);
   if(!$c||$c['status']!=='active'||($portalCid!==null&&$portalCid!==$cid)||!self::projectAllowed($pid,$cid))throw new \InvalidArgumentException('Cliente ou projeto indisponível. Selecione um projeto publicado deste cliente.');
   $status=$portalCid===null?'waiting_client':'open';$owner=$portalCid===null?self::assignment($d):null;$due=$portalCid===null?self::date($d):null;
   $s=$db->prepare('INSERT INTO support_tickets(client_id,project_id,subject,category,priority,status,assigned_to,due_date,opened_side) VALUES (?,?,?,?,?,?,?,?,?)');$s->execute([$cid,$pid?:null,$subject,$category,$priority,$status,$owner,$due,$a['side']]);$id=(int)$db->lastInsertId();$mid=self::writeMessage($db,$id,$a,'message',$body,$file,$stored);self::advance($db,$id,$a,$mid);return $id;
  });}catch(\Throwable $e){if($stored&&is_file($stored))@unlink($stored);throw $e;}
 }
 public static function reply(?int $cid,int $id,int $rev,array $d,?array $upload):void{
  $internal=$cid===null&&($d['internal']??null)==='1';$body=Client::field($d,'body',4000,false,true);$file=SupportFile::inspect($upload);
  if($internal&&$file)throw new \InvalidArgumentException('Notas internas não permitem anexos.');
  if($body===''&&!$file)throw new \InvalidArgumentException('Escreva uma mensagem ou selecione um anexo.');
  $stored=null;
  try{Database::write(static function(PDO $db)use($cid,$id,$rev,$internal,$body,$file,&$stored):void{
   $a=self::actor($cid);$t=self::checkTicket($id,$rev,$cid);
   if(!$internal&&($t['client_status']!=='active'||($t['project_id']!==null&&!$t['project_visible'])))throw new \InvalidArgumentException('O cliente está inativo ou o acompanhamento do projeto foi ocultado. Reative/publicize antes de enviar mensagens.');
   $mid=self::writeMessage($db,$id,$a,$internal?'internal':'message',$body,$file,$stored);
   if(!$internal){$status=$cid===null?'waiting_client':'waiting_team';$s=$db->prepare('UPDATE support_tickets SET status=? WHERE id=?');$s->execute([$status,$id]);}
   self::advance($db,$id,$a,$mid);
  });}catch(\Throwable $e){if($stored&&is_file($stored))@unlink($stored);throw $e;}
 }
 public static function update(int $id,int $rev,array $d):void{
  $status=Client::field($d,'status',20,true);$priority=Client::field($d,'priority',20,true);
  if(!isset(self::STATUSES[$status],self::PRIORITIES[$priority]))throw new \InvalidArgumentException('Status/prioridade inválidos.');
  Database::write(static function(PDO $db)use($id,$rev,$status,$priority,$d):void{
   $a=self::actor(null);$t=self::checkTicket($id,$rev,null);$owner=self::assignment($d);$due=self::date($d);$notes=[];$internal=[];
   if($t['status']!==$status)$notes[]='Situação: '.self::STATUSES[$t['status']].' → '.self::STATUSES[$status].'.';
   if($t['priority']!==$priority)$notes[]='Prioridade atualizada: '.self::PRIORITIES[$priority].'.';
   if($t['due_date']!==$due)$notes[]='Prazo: '.($due?Lead::date($due):'sem prazo definido').'.';
   if((int)$t['assigned_to']!==(int)$owner)$internal[]='Responsável alterado'.($owner?' para administrador #'.$owner:': sem responsável').'.';
   if(!$notes&&!$internal)throw new \InvalidArgumentException('Nenhuma alteração informada.');
   $s=$db->prepare('UPDATE support_tickets SET status=?,priority=?,assigned_to=?,due_date=? WHERE id=?');$s->execute([$status,$priority,$owner,$due,$id]);$tmp=null;$mid=0;
   if($notes)$mid=self::writeMessage($db,$id,$a,'event',implode(' ',$notes),null,$tmp);
   if($internal)$mid=self::writeMessage($db,$id,$a,'internal',implode(' ',$internal),null,$tmp);
   self::advance($db,$id,$a,$mid);
  });
 }
 public static function closeByClient(int $cid,int $id,int $rev):void{
  Database::write(static function(PDO $db)use($cid,$id,$rev):void{
   $a=self::actor($cid);$t=self::checkTicket($id,$rev,$cid);
   if($t['status']!=='resolved')throw new \InvalidArgumentException('Apenas solicitações resolvidas podem ser encerradas pelo cliente.');
   $s=$db->prepare("UPDATE support_tickets SET status='closed' WHERE id=?");$s->execute([$id]);$tmp=null;$mid=self::writeMessage($db,$id,$a,'event','Solicitação encerrada pelo cliente.',null,$tmp);self::advance($db,$id,$a,$mid);
  });
 }
 public static function messages(int $id,?int $cid,int $page):array{
  if(!self::find($id,$cid))throw new \InvalidArgumentException('Solicitação indisponível.');
  $w=['m.ticket_id=?'];$args=[$id];if($cid!==null)$w[]="m.kind<>'internal'";
  $r=Client::paginate('support_messages m LEFT JOIN support_attachments a ON a.message_id=m.id','m.id,m.side,m.kind,m.author_name,m.body,m.created_at,a.id AS attachment_id,a.original_name,a.size_bytes',$w,$args,$page,'m.id DESC');$r['items']=array_reverse($r['items']);return $r;
 }
 public static function markRead(int $id,?int $cid,int $seen):void{
  if($seen<1)return;
  Database::write(static function(PDO $db)use($id,$cid,$seen):void{
   $a=self::actor($cid);if(!self::find($id,$cid))return;
   $s=$db->prepare('SELECT id FROM support_messages WHERE ticket_id=? AND id=?'.($cid!==null?" AND kind<>'internal'":''));$s->execute([$id,$seen]);if(!$s->fetchColumn())return;
   $marker=$a['side']==='client'?'client_read_id':'staff_read_id';$s=$db->prepare("UPDATE support_tickets SET $marker=GREATEST($marker,?) WHERE id=?");$s->execute([$seen,$id]);
  });
 }
 public static function attachment(int $id,?int $cid):?array{
  $w='a.id=?';$args=[$id];if($cid!==null){$w.=" AND s.client_id=? AND m.kind<>'internal' AND ".self::visible();$args[]=$cid;}
  $s=Database::pdo()->prepare('SELECT a.* FROM support_attachments a JOIN support_messages m ON m.id=a.message_id JOIN support_tickets s ON s.id=m.ticket_id LEFT JOIN portal_projects pp ON pp.project_id=s.project_id WHERE '.$w);$s->execute($args);return $s->fetch()?:null;
 }
 public static function listing(?int $cid,array $f,int $page):array{
  $w=[];$args=[];$portal=$cid!==null;if($portal){$w[]='s.client_id=?';$args[]=$cid;$w[]=self::visible();}
  elseif(!empty($f['client_id'])){$w[]='s.client_id=?';$args[]=(int)$f['client_id'];}
  if(!empty($f['project_id'])){$w[]='s.project_id=?';$args[]=(int)$f['project_id'];}
  if(!empty($f['q'])){$l=Client::like($f['q']);$w[]="(s.subject LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR p.title LIKE ? ESCAPE '!' OR CONCAT('SOL-',LPAD(s.id,GREATEST(5,LENGTH(s.id)),0))=?)";array_push($args,$l,$l,$l,strtoupper($f['q']));}
  if(isset(self::STATUSES[$f['status']??''])){$w[]='s.status=?';$args[]=$f['status'];}
  elseif(($f['status']??'')==='overdue'){$w[]="s.status NOT IN ('resolved','closed') AND s.due_date<?";$args[]=Lead::today();}
  if(isset(self::PRIORITIES[$f['priority']??''])){$w[]='s.priority=?';$args[]=$f['priority'];}
  if(!$portal&&!empty($f['assigned_to'])){$w[]='s.assigned_to=?';$args[]=(int)$f['assigned_to'];}
  $unread=self::unreadExpr($portal);if(!empty($f['unread']))$w[]=$unread;
  return Client::paginate(self::from(),'s.*,c.name AS client_name,p.title AS project_title,u.name AS assigned_name,'.$unread.' AS unread',$w,$args,$page,'s.updated_at DESC,s.id DESC');
 }
 public static function unread(?int $cid):int{
  $w=[self::unreadExpr($cid!==null)];$args=[];if($cid!==null){$w[]='s.client_id=?';$args[]=$cid;$w[]=self::visible();}
  $s=Database::pdo()->prepare('SELECT COUNT(*) FROM '.self::from().' WHERE '.implode(' AND ',$w));$s->execute($args);return (int)$s->fetchColumn();
 }
 public static function stats(?int $cid):array{
  $w=$cid!==null?' WHERE s.client_id=? AND '.self::visible():'';
  $s=Database::pdo()->prepare("SELECT COUNT(*) AS total,COALESCE(SUM(s.status NOT IN ('resolved','closed')),0) AS pending,COALESCE(SUM(s.status='waiting_client'),0) AS waiting_client,COALESCE(SUM(s.status='waiting_team'),0) AS waiting_team,COALESCE(SUM(s.status NOT IN ('resolved','closed') AND s.due_date<?),0) AS overdue FROM ".self::from().$w);$s->execute($cid!==null?[Lead::today(),$cid]:[Lead::today()]);$r=$s->fetch();$r['unread']=self::unread($cid);return $r;
 }
}
