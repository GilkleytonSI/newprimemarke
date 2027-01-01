<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\{Database,DeliveryFile};
use PDO;
final class WorkProject{
 public const STATUSES=['planned'=>'Planejado','in_progress'=>'Em andamento','paused'=>'Pausado','completed'=>'Concluído','cancelled'=>'Cancelado'];
 public const TASKS=['pending'=>'Pendente','in_progress'=>'Em andamento','done'=>'Concluída','cancelled'=>'Cancelada'];
 public const DELIVERIES=['pending'=>'Pendente','review'=>'Em revisão','changes'=>'Ajustes solicitados','approved'=>'Aprovada','cancelled'=>'Cancelada'];
 public static function ref(int $id):string{return 'PRJ-'.str_pad((string)$id,5,'0',STR_PAD_LEFT);}
 public static function forContract(int $id):?array{$s=Database::pdo()->prepare('SELECT id,title,status FROM work_projects WHERE contract_id=?');$s->execute([$id]);return $s->fetch()?:null;}
 public static function find(int $id):?array{
  $s=Database::pdo()->prepare('SELECT p.*,t.title AS contract_title,t.status AS contract_status,t.start_date AS contract_start,t.end_date AS contract_end,c.name AS client_name,c.id AS client_id,u.name AS owner_name,u.active AS owner_active FROM work_projects p JOIN contracts t ON t.id=p.contract_id JOIN clients c ON c.id=t.client_id LEFT JOIN users u ON u.id=p.owner_id WHERE p.id=?');$s->execute([$id]);$p=$s->fetch();return $p?:null;
 }
 public static function open(array $p):bool{return !in_array($p['status'],['completed','cancelled'],true);}
 public static function owners():array{return Database::pdo()->query("SELECT id,name,active,role FROM users WHERE role IN ('superadmin','admin') ORDER BY active DESC,name,id")->fetchAll();}
 private static function owner(array $d):?int{
  $v=Client::field($d,'owner_id',18);if($v==='')return null;if(!preg_match('/^[1-9][0-9]{0,17}$/D',$v))throw new \InvalidArgumentException('Responsável inválido.');
  $s=Database::pdo()->prepare("SELECT id FROM users WHERE id=? AND active=1 AND role IN ('superadmin','admin')");$s->execute([(int)$v]);if(!$s->fetchColumn())throw new \InvalidArgumentException('Selecione um administrador ativo.');return (int)$v;
 }
 private static function date(array $d,string $k,bool $req=false):?string{
  $v=Client::field($d,$k,10,$req);if($v==='')return null;$dt=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$dt||$dt->format('Y-m-d')!==$v||$v<'1000-01-01')throw new \InvalidArgumentException('Informe datas válidas.');return $v;
 }
 private static function history(PDO $db,int $id,array $a,string $message):void{
  $s=$db->prepare('INSERT INTO work_history(project_id,actor_id,actor_name,description) VALUES (?,?,?,?)');$s->execute([$id,$a['id'],$a['name'],$message]);
 }
 private static function bump(PDO $db,int $id,array $a,string $message):void{
  $s=$db->prepare('UPDATE work_projects SET revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?');$s->execute([$id]);self::history($db,$id,$a,$message);
 }
 private static function guard(int $id,int $revision):array{
  $p=self::find($id);if(!$p||!self::open($p)||(int)$p['revision']!==$revision)throw new \InvalidArgumentException('Projeto encerrado, inexistente ou atualizado em outra aba. Recarregue o registro.');return $p;
 }
 private static function projectData(array $d,array $contract):array{
  $title=Client::field($d,'title',160,true);$description=Client::field($d,'description',5000,false,true);$owner=self::owner($d);$start=self::date($d,'start_date',true);$due=self::date($d,'due_date');
  if($start<$contract['start_date']||($due&&$due<$start))throw new \InvalidArgumentException('O início deve respeitar o início do contrato e o prazo deve ser igual ou posterior ao início.');return [$title,$description,$owner,$start,$due];
 }
 public static function save(int $id,int $revision,int $contractId,array $d):int{
  return Database::write(static function(PDO $db)use($id,$revision,$contractId,$d):int{
   $a=Client::actor('work.manage');$p=$id?self::guard($id,$revision):null;$contract=Contract::find($p?(int)$p['contract_id']:$contractId);
   if(!$contract||(!$p&&($contract['effective']!=='active'||$contract['client_status']!=='active'||self::forContract($contractId))))throw new \InvalidArgumentException('Selecione um contrato vigente, de cliente ativo, ainda sem projeto.');
   $v=self::projectData($d,$contract);
   if($p){
    // Existing tasks may not be moved before the newly chosen project start.
    $s=$db->prepare('SELECT MIN(due_date) FROM (SELECT due_date FROM work_stages WHERE project_id=? UNION ALL SELECT ta.due_date FROM work_tasks ta JOIN work_stages st ON st.id=ta.stage_id WHERE st.project_id=? UNION ALL SELECT due_date FROM work_deliveries WHERE project_id=?) a');$s->execute([$id,$id,$id]);$min=$s->fetchColumn();
    if($min!==null&&$min!==false&&$min<$v[3])throw new \InvalidArgumentException('Há etapas, tarefas ou entregas com prazos anteriores ao novo início.');
    $s=$db->prepare('UPDATE work_projects SET title=?,description=?,owner_id=?,start_date=?,due_date=? WHERE id=?');$s->execute([...$v,$id]);self::bump($db,$id,$a,'Dados do projeto atualizados.');return $id;
   }
   $s=$db->prepare('INSERT INTO work_projects(contract_id,title,description,owner_id,start_date,due_date,created_by) VALUES (?,?,?,?,?,?,?)');$s->execute([$contractId,...$v,$a['id']]);$id=(int)$db->lastInsertId();self::history($db,$id,$a,'Projeto criado a partir de '.Contract::ref($contractId).'.');
   if(($d['template']??null)==='1'){
    $st=$db->prepare('INSERT INTO work_stages(project_id,title,sort_order) VALUES (?,?,?)');$ta=$db->prepare("INSERT INTO work_tasks(stage_id,title,description) VALUES (?,?,'')");
    $position=0;foreach(['Planejamento'=>['Confirmar escopo e requisitos'],'Desenvolvimento'=>['Implementar solução'],'Revisão e testes'=>['Validar funcionalidades e ajustes'],'Entrega'=>['Preparar entrega final']] as $name=>$tasks){$st->execute([$id,$name,++$position]);$sid=(int)$db->lastInsertId();foreach($tasks as $task)$ta->execute([$sid,$task]);}
    $s=$db->prepare("INSERT INTO work_deliveries(project_id,stage_id,title,description) VALUES (?,?,?,'')");$s->execute([$id,$sid,'Entrega final']);self::history($db,$id,$a,'Modelo de quatro etapas, tarefas iniciais e entrega final criado.');
   }
   return $id;
  });
 }
 private static function child(PDO $db,string $type,int $id,int $project):array{
  if($type==='stage')$sql='SELECT * FROM work_stages WHERE id=? AND project_id=?';
  elseif($type==='task')$sql='SELECT t.* FROM work_tasks t JOIN work_stages s ON s.id=t.stage_id WHERE t.id=? AND s.project_id=?';
  elseif($type==='delivery')$sql='SELECT * FROM work_deliveries WHERE id=? AND project_id=?';
  else throw new \LogicException('Tipo inválido.');
  $s=$db->prepare($sql);$s->execute([$id,$project]);$r=$s->fetch();if(!$r)throw new \InvalidArgumentException('Registro não pertence a este projeto.');return $r;
 }
 private static function due(array $d,array $p):?string{$date=self::date($d,'due_date');if($date&&$date<$p['start_date'])throw new \InvalidArgumentException('O prazo não pode ser anterior ao início do projeto.');return $date;}
 public static function stage(int $pid,int $revision,int $id,array $d):void{
  Database::write(static function(PDO $db)use($pid,$revision,$id,$d):void{
   $a=Client::actor('work.manage');$p=self::guard($pid,$revision);$title=Client::field($d,'title',120,true);$order=Client::field($d,'sort_order',5,true);if(!preg_match('/^[0-9]+$/D',$order))throw new \InvalidArgumentException('Ordem inválida.');$due=self::due($d,$p);
   if($id){self::child($db,'stage',$id,$pid);$s=$db->prepare('UPDATE work_stages SET title=?,sort_order=?,due_date=? WHERE id=?');$s->execute([$title,(int)$order,$due,$id]);}
   else{$s=$db->prepare('INSERT INTO work_stages(project_id,title,sort_order,due_date) VALUES (?,?,?,?)');$s->execute([$pid,$title,(int)$order,$due]);$id=(int)$db->lastInsertId();}
   self::bump($db,$pid,$a,'Etapa #'.$id.' salva: '.$title.'.');
  });
 }
 public static function task(int $pid,int $revision,int $id,int $stage,array $d):void{
  Database::write(static function(PDO $db)use($pid,$revision,$id,$stage,$d):void{
   $a=Client::actor('work.manage');$p=self::guard($pid,$revision);self::child($db,'stage',$stage,$pid);$title=Client::field($d,'title',160,true);$description=Client::field($d,'description',2000,false,true);$owner=self::owner($d);$due=self::due($d,$p);$status=Client::field($d,'status',20,true);if(!isset(self::TASKS[$status]))throw new \InvalidArgumentException('Situação inválida.');
   if($id){self::child($db,'task',$id,$pid);$s=$db->prepare('UPDATE work_tasks SET stage_id=?,title=?,description=?,owner_id=?,due_date=?,status=?,updated_at=UTC_TIMESTAMP() WHERE id=?');$s->execute([$stage,$title,$description,$owner,$due,$status,$id]);}
   else{$s=$db->prepare('INSERT INTO work_tasks(stage_id,title,description,owner_id,due_date,status) VALUES (?,?,?,?,?,?)');$s->execute([$stage,$title,$description,$owner,$due,$status]);$id=(int)$db->lastInsertId();}
   self::bump($db,$pid,$a,'Tarefa #'.$id.' salva: '.$title.' — '.self::TASKS[$status].'.');
  });
 }
 public static function taskState(int $pid,int $revision,int $id,string $status):void{
  Database::write(static function(PDO $db)use($pid,$revision,$id,$status):void{
   $a=Client::actor('work.manage');self::guard($pid,$revision);$t=self::child($db,'task',$id,$pid);
   if(!in_array($status,['pending','done'],true)||$t['status']==='cancelled'||$t['status']===$status)throw new \InvalidArgumentException('Situação de checklist inválida.');
   $s=$db->prepare('UPDATE work_tasks SET status=?,updated_at=UTC_TIMESTAMP() WHERE id=?');$s->execute([$status,$id]);self::bump($db,$pid,$a,'Checklist: tarefa #'.$id.' — '.self::TASKS[$status].'.');
  });
 }
 public static function delivery(int $pid,int $revision,int $id,int $stage,array $d):void{
  Database::write(static function(PDO $db)use($pid,$revision,$id,$stage,$d):void{
   $a=Client::actor('work.manage');$p=self::guard($pid,$revision);if($stage)self::child($db,'stage',$stage,$pid);$title=Client::field($d,'title',160,true);$description=Client::field($d,'description',2000,false,true);$due=self::due($d,$p);
   if($id){$old=self::child($db,'delivery',$id,$pid);if(!in_array($old['status'],['pending','changes'],true))throw new \InvalidArgumentException('Edite entregas pendentes ou com ajustes solicitados.');$s=$db->prepare('UPDATE work_deliveries SET stage_id=?,title=?,description=?,due_date=? WHERE id=?');$s->execute([$stage?:null,$title,$description,$due,$id]);}
   else{$s=$db->prepare('INSERT INTO work_deliveries(project_id,stage_id,title,description,due_date) VALUES (?,?,?,?,?)');$s->execute([$pid,$stage?:null,$title,$description,$due]);$id=(int)$db->lastInsertId();}
   self::bump($db,$pid,$a,'Entrega #'.$id.' salva: '.$title.'.');
  });
 }
 public static function upload(int $pid,int $revision,int $id,array $d,array $file):void{
  $note=Client::field($d,'note',2000,false,true);$f=DeliveryFile::inspect($file);$stored=null;
  try{Database::write(static function(PDO $db)use($pid,$revision,$id,$note,$f,&$stored):void{
   $a=Client::actor('work.manage');self::guard($pid,$revision);$delivery=self::child($db,'delivery',$id,$pid);if(!in_array($delivery['status'],['pending','changes'],true))throw new \InvalidArgumentException('Solicite ajustes antes de enviar outra versão.');
   $s=$db->prepare('SELECT COALESCE(MAX(version_no),0)+1 FROM work_delivery_versions WHERE delivery_id=?');$s->execute([$id]);$version=(int)$s->fetchColumn();
   $stored=DeliveryFile::move($f);
   $s=$db->prepare('INSERT INTO work_delivery_versions(delivery_id,version_no,original_name,storage_name,mime,size_bytes,sha256,note,actor_id,actor_name) VALUES (?,?,?,?,?,?,?,?,?,?)');$s->execute([$id,$version,$f['name'],$f['storage'],$f['mime'],$f['size'],$f['hash'],$note,$a['id'],$a['name']]);
   $s=$db->prepare("UPDATE work_deliveries SET status='review' WHERE id=?");$s->execute([$id]);self::bump($db,$pid,$a,'Entrega #'.$id.' — versão '.$version.' enviada para revisão.');
  });}catch(\Throwable $e){if($stored&&is_file($stored))@unlink($stored);throw $e;}
 }
 public static function review(int $pid,int $revision,int $id,string $status,array $d):void{
  $reason=Client::field($d,'reason',2000,in_array($status,['changes','cancelled'],true),true);
  Database::write(static function(PDO $db)use($pid,$revision,$id,$status,$reason):void{
   $a=Client::actor('work.manage');self::guard($pid,$revision);$r=self::child($db,'delivery',$id,$pid);if(PortalProject::pending($id))throw new \InvalidArgumentException('A versão está em revisão pelo cliente. Revogue o compartilhamento antes de decidir internamente.');$allowed=['pending'=>['cancelled'],'review'=>['approved','changes','cancelled'],'changes'=>['cancelled'],'approved'=>['changes'],'cancelled'=>[]];
   if(!in_array($status,$allowed[$r['status']]??[],true))throw new \InvalidArgumentException('Transição de entrega inválida.');
   $s=$db->prepare('UPDATE work_deliveries SET status=? WHERE id=?');$s->execute([$status,$id]);self::bump($db,$pid,$a,'Entrega #'.$id.' — '.self::DELIVERIES[$status].($reason!==''?': '.$reason:'.'));
  });
 }
 public static function progress(int $pid):array{
  $s=Database::pdo()->prepare("SELECT COUNT(*) AS total,COALESCE(SUM(t.status='done'),0) AS done FROM work_tasks t JOIN work_stages st ON st.id=t.stage_id WHERE st.project_id=? AND t.status<>'cancelled'");$s->execute([$pid]);$r=$s->fetch();$total=(int)$r['total'];$done=(int)$r['done'];
  $s=Database::pdo()->prepare("SELECT COUNT(*) AS total,COALESCE(SUM(status='approved'),0) AS approved FROM work_deliveries WHERE project_id=? AND status<>'cancelled'");$s->execute([$pid]);$d=$s->fetch();
  return ['total'=>$total,'done'=>$done,'percent'=>$total?(int)floor(100*$done/$total):0,'deliveries'=>(int)$d['total'],'approved'=>(int)$d['approved']];
 }
 public static function change(int $pid,int $revision,string $status,array $d):void{
  $reason=Client::field($d,'reason',2000,$status==='cancelled',true);
  Database::write(static function(PDO $db)use($pid,$revision,$status,$reason):void{
   $a=Client::actor('work.manage');$p=self::guard($pid,$revision);$allowed=['planned'=>['in_progress','cancelled'],'in_progress'=>['paused','completed','cancelled'],'paused'=>['in_progress','cancelled']];
   if(!in_array($status,$allowed[$p['status']]??[],true))throw new \InvalidArgumentException('Transição de projeto inválida.');
   if($status==='completed'){$pr=self::progress($pid);if(!$pr['total']||$pr['done']!==$pr['total']||!$pr['deliveries']||$pr['approved']!==$pr['deliveries'])throw new \InvalidArgumentException('Conclua todas as tarefas não canceladas e aprove todas as entregas não canceladas (ao menos uma tarefa e uma entrega).');}
   if($status==='in_progress'&&$p['start_date']>Lead::today())throw new \InvalidArgumentException('A data de início planejada ainda não chegou.');
   $s=$db->prepare('UPDATE work_projects SET status=?,closed_at='. (in_array($status,['completed','cancelled'],true)?'UTC_TIMESTAMP()':'NULL').' WHERE id=?');$s->execute([$status,$pid]);self::bump($db,$pid,$a,'Projeto — '.self::STATUSES[$status].($reason!==''?': '.$reason:'.'));
  });
 }
 public static function note(int $pid,int $revision,array $d):void{
  $v=Client::field($d,'note',2000,true,true);Database::write(static function(PDO $db)use($pid,$revision,$v):void{$a=Client::actor('work.manage');self::guard($pid,$revision);self::bump($db,$pid,$a,'Observação: '.$v);});
 }
 public static function details(int $pid,int $page):array{
  $db=Database::pdo();$s=$db->prepare('SELECT * FROM work_stages WHERE project_id=? ORDER BY sort_order,id');$s->execute([$pid]);$st=$s->fetchAll();
  $s=$db->prepare('SELECT t.*,u.name AS owner_name,u.active AS owner_active FROM work_tasks t JOIN work_stages st ON st.id=t.stage_id LEFT JOIN users u ON u.id=t.owner_id WHERE st.project_id=? ORDER BY t.id');$s->execute([$pid]);$tasks=[];foreach($s->fetchAll() as $t)$tasks[(int)$t['stage_id']][]=$t;
  $s=$db->prepare('SELECT d.*,st.title AS stage_title FROM work_deliveries d LEFT JOIN work_stages st ON st.id=d.stage_id WHERE d.project_id=? ORDER BY d.id');$s->execute([$pid]);$deliveries=$s->fetchAll();
  $s=$db->prepare('SELECT v.id,v.delivery_id,v.version_no,v.original_name,v.size_bytes,v.note,v.actor_name,v.created_at FROM work_delivery_versions v JOIN work_deliveries d ON d.id=v.delivery_id WHERE d.project_id=? ORDER BY v.version_no DESC');$s->execute([$pid]);$versions=[];foreach($s->fetchAll() as $v)$versions[(int)$v['delivery_id']][]=$v;
  $s=$db->prepare('SELECT COUNT(*) FROM work_history WHERE project_id=?');$s->execute([$pid]);$total=(int)$s->fetchColumn();$pages=max(1,(int)ceil($total/20));$page=max(1,min($page,$pages));$offset=($page-1)*20;
  $s=$db->prepare('SELECT * FROM work_history WHERE project_id=? ORDER BY id DESC LIMIT 20 OFFSET '.$offset);$s->execute([$pid]);
  return ['stages'=>$st,'tasks'=>$tasks,'deliveries'=>$deliveries,'versions'=>$versions,'history'=>['items'=>$s->fetchAll(),'page'=>$page,'pages'=>$pages,'total'=>$total]];
 }
 public static function version(int $id):?array{$s=Database::pdo()->prepare('SELECT v.*,d.project_id FROM work_delivery_versions v JOIN work_deliveries d ON d.id=v.delivery_id WHERE v.id=?');$s->execute([$id]);return $s->fetch()?:null;}
 public static function listing(string $q,string $status,int $owner,int $page):array{
  $w=[];$args=[];if($q!==''){$l=Client::like($q);$w[]="(p.title LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR c.company LIKE ? ESCAPE '!' OR CONCAT('PRJ-',LPAD(p.id,GREATEST(5,LENGTH(p.id)),0))=?)";$args=[$l,$l,$l,strtoupper($q)];}
  if(isset(self::STATUSES[$status])){$w[]='p.status=?';$args[]=$status;}elseif($status==='overdue'){$w[]="p.status IN ('planned','in_progress','paused') AND p.due_date<?";$args[]=Lead::today();}
  if($owner){$w[]='p.owner_id=?';$args[]=$owner;}
  $list=Client::paginate('work_projects p JOIN contracts t ON t.id=p.contract_id JOIN clients c ON c.id=t.client_id LEFT JOIN users u ON u.id=p.owner_id','p.*,c.name AS client_name,u.name AS owner_name',$w,$args,$page,'p.id DESC');foreach($list['items'] as &$r)$r['progress']=self::progress((int)$r['id']);unset($r);return $list;
 }
 public static function stats():array{
  $out=array_fill_keys(array_keys(self::STATUSES),0);$out['overdue']=0;$s=Database::pdo()->prepare("SELECT status,COUNT(*) n,SUM(CASE WHEN status IN ('planned','in_progress','paused') AND due_date<? THEN 1 ELSE 0 END) overdue FROM work_projects GROUP BY status");$s->execute([Lead::today()]);foreach($s as $r){$out[$r['status']]=(int)$r['n'];$out['overdue']+=(int)$r['overdue'];}return $out;
 }
}
