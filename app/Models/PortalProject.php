<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\{Database,PortalAuth};
use PDO;
final class PortalProject{
 public const STATES=['review'=>'Aguardando sua revisão','approved'=>'Aprovada pelo cliente','changes'=>'Ajustes solicitados','final'=>'Arquivo final disponibilizado'];
 public static function settings(int $pid):array{
  $s=Database::pdo()->prepare('SELECT visible,public_note,updated_at FROM portal_projects WHERE project_id=?');$s->execute([$pid]);return $s->fetch()?:['visible'=>0,'public_note'=>'','updated_at'=>null];
 }
 public static function shares(int $pid):array{
  $s=Database::pdo()->prepare('SELECT ps.* FROM portal_shares ps JOIN work_delivery_versions v ON v.id=ps.version_id JOIN work_deliveries d ON d.id=v.delivery_id WHERE d.project_id=?');$s->execute([$pid]);$out=[];foreach($s as $r)$out[(int)$r['version_id']]=$r;return $out;
 }
 private static function history(PDO $db,int $pid,?array $a,string $message,string $name='Cliente'):void{
  $s=$db->prepare('UPDATE work_projects SET revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?');$s->execute([$pid]);
  $s=$db->prepare('INSERT INTO work_history(project_id,actor_id,actor_name,description) VALUES (?,?,?,?)');$s->execute([$pid,$a['id']??null,$a['name']??$name,$message]);
 }
 private static function guard(int $pid,int $revision):array{
  $p=WorkProject::find($pid);if(!$p||(int)$p['revision']!==$revision)throw new \InvalidArgumentException('Projeto alterado ou inexistente. Atualize a página.');return $p;
 }
 public static function visibility(int $pid,int $revision,array $d):void{
  $visible=($d['visible']??null)==='1';$note=Client::field($d,'public_note',2000,false,true);
  Database::write(static function(PDO $db)use($pid,$revision,$visible,$note):void{
   $a=Client::actor('portal.manage');self::guard($pid,$revision);
   $s=$db->prepare('INSERT INTO portal_projects(project_id,visible,public_note,updated_by) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE visible=VALUES(visible),public_note=VALUES(public_note),updated_by=VALUES(updated_by),updated_at=UTC_TIMESTAMP()');$s->execute([$pid,(int)$visible,$note,$a['id']]);self::history($db,$pid,$a,$visible?'Portal: acompanhamento publicado.':'Portal: acompanhamento ocultado.');
  });
 }
 private static function versionRow(int $id):?array{
  $s=Database::pdo()->prepare("SELECT v.*,d.project_id,d.title AS delivery_title,d.status AS delivery_status,p.status AS project_status,p.revision,t.client_id,pp.visible AS project_visible,ps.status AS share_status,ps.visible AS share_visible,ps.public_note,ps.decision_at,ps.decision_note,ps.decision_name,(SELECT MAX(v2.version_no) FROM work_delivery_versions v2 WHERE v2.delivery_id=v.delivery_id) AS latest FROM work_delivery_versions v JOIN work_deliveries d ON d.id=v.delivery_id JOIN work_projects p ON p.id=d.project_id JOIN contracts t ON t.id=p.contract_id LEFT JOIN portal_projects pp ON pp.project_id=p.id LEFT JOIN portal_shares ps ON ps.version_id=v.id WHERE v.id=?");$s->execute([$id]);return $s->fetch()?:null;
 }
 public static function pending(int $deliveryId):bool{
  $s=Database::pdo()->prepare("SELECT 1 FROM portal_shares ps JOIN work_delivery_versions v ON v.id=ps.version_id WHERE v.delivery_id=? AND ps.visible=1 AND ps.status='review' LIMIT 1");$s->execute([$deliveryId]);return $s->fetchColumn()!==false;
 }
 public static function release(int $pid,int $revision,int $versionId,string $mode,array $d):void{
  if(!in_array($mode,['review','final','revoke'],true))throw new \InvalidArgumentException('Ação inválida.');
  $note=Client::field($d,'public_note',2000,false,true);
  Database::write(static function(PDO $db)use($pid,$revision,$versionId,$mode,$note):void{
   $a=Client::actor('portal.manage');$p=self::guard($pid,$revision);$v=self::versionRow($versionId);
   if(!$v||(int)$v['project_id']!==$pid)throw new \InvalidArgumentException('Versão não pertence a este projeto.');
   if($mode==='revoke'){
    if(!$v['share_visible'])throw new \InvalidArgumentException('Arquivo já está privado.');
    $s=$db->prepare('UPDATE portal_shares SET visible=0 WHERE version_id=?');$s->execute([$versionId]);self::history($db,$pid,$a,'Portal: acesso revogado à entrega #'.$v['delivery_id'].' v'.$v['version_no'].'.');return;
   }
   if(!$v['project_visible'])throw new \InvalidArgumentException('Publique primeiro o acompanhamento do projeto.');
   if((int)$v['version_no']!==(int)$v['latest'])throw new \InvalidArgumentException('Publique apenas a versão mais recente.');
   if($mode==='review'&&(!WorkProject::open($p)||$v['delivery_status']!=='review'))throw new \InvalidArgumentException('Somente versões em revisão de projetos abertos podem solicitar aprovação.');
   if($mode==='final'&&($v['delivery_status']!=='approved'||$p['status']==='cancelled'))throw new \InvalidArgumentException('Somente versões aprovadas e não canceladas podem ser disponibilizadas como arquivo final.');
   if($v['share_visible'])throw new \InvalidArgumentException('Esta versão já está disponível no portal.');
   if($v['share_status']==='changes'||($v['share_status']==='approved'&&$mode!=='final'))throw new \InvalidArgumentException('O cliente já decidiu sobre esta versão. Envie uma nova versão para revisão.');
   // Preserve the original decision and timestamp when restoring an approved version.
   $state=$v['share_status']==='approved'?'approved':$mode;
   if($v['share_status']!==null){
    $s=$db->prepare('UPDATE portal_shares SET visible=1,status=?,public_note=?,released_by=?,released_at=UTC_TIMESTAMP() WHERE version_id=?');$s->execute([$state,$note,$a['id'],$versionId]);
   }else{
    $s=$db->prepare("INSERT INTO portal_shares(version_id,status,public_note,released_by,decision_note) VALUES (?,?,?,?,'')");$s->execute([$versionId,$state,$note,$a['id']]);
   }
   self::history($db,$pid,$a,'Portal: entrega #'.$v['delivery_id'].' v'.$v['version_no'].' disponibilizada '.($mode==='review'?'para revisão do cliente.':'como arquivo final.'));
  });
 }
 public static function listing(int $client,int $page):array{
  $list=Client::paginate('work_projects p JOIN contracts t ON t.id=p.contract_id JOIN portal_projects pp ON pp.project_id=p.id','p.id,p.title,p.status,p.start_date,p.due_date,p.contract_id,pp.public_note',['t.client_id=?','pp.visible=1'],[$client],$page,'p.id DESC');foreach($list['items'] as &$p)$p['progress']=WorkProject::progress((int)$p['id']);unset($p);return $list;
 }
 public static function find(int $pid,int $client):?array{
  $s=Database::pdo()->prepare('SELECT p.id,p.title,p.status,p.start_date,p.due_date,p.contract_id,p.revision,pp.public_note,t.title AS contract_title,t.status AS contract_status,t.start_date AS contract_start,t.end_date AS contract_end FROM work_projects p JOIN contracts t ON t.id=p.contract_id JOIN portal_projects pp ON pp.project_id=p.id WHERE p.id=? AND t.client_id=? AND pp.visible=1');$s->execute([$pid,$client]);return $s->fetch()?:null;
 }
 public static function detail(int $pid,int $client):?array{
  $p=self::find($pid,$client);if(!$p)return null;
  // Deliberately project only stage titles, dates, counts, and explicitly released versions.
  $db=Database::pdo();$s=$db->prepare("SELECT st.id,st.title,st.due_date,COUNT(CASE WHEN t.status<>'cancelled' THEN 1 END) AS total,COUNT(CASE WHEN t.status='done' THEN 1 END) AS done FROM work_stages st LEFT JOIN work_tasks t ON t.stage_id=st.id WHERE st.project_id=? GROUP BY st.id,st.title,st.due_date,st.sort_order ORDER BY st.sort_order,st.id");$s->execute([$pid]);$st=$s->fetchAll();
  $s=$db->prepare("SELECT v.id,v.version_no,v.original_name,v.size_bytes,d.id AS delivery_id,d.title,d.status AS delivery_status,ps.status,ps.public_note,ps.released_at,ps.decision_at,ps.decision_note,(SELECT MAX(v2.version_no) FROM work_delivery_versions v2 WHERE v2.delivery_id=d.id) AS latest FROM portal_shares ps JOIN work_delivery_versions v ON v.id=ps.version_id JOIN work_deliveries d ON d.id=v.delivery_id WHERE d.project_id=? AND ps.visible=1 ORDER BY d.id,v.version_no DESC");$s->execute([$pid]);return ['project'=>$p,'progress'=>WorkProject::progress($pid),'stages'=>$st,'versions'=>$s->fetchAll()];
 }
 public static function canReview(array $v,array $p):bool{
  return $v['status']==='review'&&$v['delivery_status']==='review'&&(int)$v['version_no']===(int)$v['latest']&&WorkProject::open($p);
 }
 public static function download(int $id,int $client):?array{
  $v=self::versionRow($id);if(!$v||(int)$v['client_id']!==$client||!$v['project_visible']||!$v['share_visible'])return null;return $v;
 }
 public static function decide(int $pid,int $versionId,int $revision,string $status,array $d):void{
  if(!in_array($status,['approved','changes'],true))throw new \InvalidArgumentException('Decisão inválida.');
  $note=Client::field($d,'note',2000,$status==='changes',true);
  Database::write(static function(PDO $db)use($pid,$versionId,$revision,$status,$note):void{
   $a=PortalAuth::user(true);if(!$a)throw new \InvalidArgumentException('Sessão encerrada. Entre novamente.');
   $p=self::find($pid,(int)$a['client_id']);$v=self::download($versionId,(int)$a['client_id']);
   if(!$p||!$v||(int)$v['project_id']!==$pid||(int)$p['revision']!==$revision||!self::canReview(['status'=>$v['share_status'],'delivery_status'=>$v['delivery_status'],'version_no'=>$v['version_no'],'latest'=>$v['latest']],$p))throw new \InvalidArgumentException('Entrega indisponível ou atualizada. Recarregue a página.');
   $s=$db->prepare('UPDATE portal_shares SET status=?,decision_at=UTC_TIMESTAMP(),decision_note=?,decision_client_id=?,decision_name=? WHERE version_id=?');$s->execute([$status,$note,$a['client_id'],$a['name'],$versionId]);
   $s=$db->prepare('UPDATE work_deliveries SET status=? WHERE id=?');$s->execute([$status,$v['delivery_id']]);self::history($db,$pid,null,'Portal: cliente '.($status==='approved'?'aprovou':'solicitou ajustes em').' entrega #'.$v['delivery_id'].' v'.$v['version_no'].($note!==''?'. '.$note:'.'),$a['name']);
  });
 }
}
