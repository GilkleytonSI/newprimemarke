<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
use PDO;
final class Contract{
 public const STATUSES=['draft'=>'Rascunho','active'=>'Ativo','scheduled'=>'A iniciar','expired'=>'Vencido','completed'=>'Concluído','cancelled'=>'Cancelado'];
 public static function ref(int $id):string{return 'CTR-'.str_pad((string)$id,5,'0',STR_PAD_LEFT);}
 public static function effective(array $row):string{if($row['status']!=='active')return $row['status'];$today=Lead::today();return $row['end_date']!==null&&$row['end_date']<$today?'expired':($row['start_date']>$today?'scheduled':'active');}
 public static function find(int $id):?array{
  $s=Database::pdo()->prepare('SELECT t.*,c.name AS client_name,c.status AS client_status FROM contracts t JOIN clients c ON c.id=t.client_id WHERE t.id=?');$s->execute([$id]);$r=$s->fetch();if(!$r)return null;$r['snapshot']=json_decode($r['snapshot'],true,512,JSON_THROW_ON_ERROR);$r['effective']=self::effective($r);return $r;
 }
 public static function forProposal(int $id):?array{$s=Database::pdo()->prepare('SELECT id,status,start_date,end_date FROM contracts WHERE proposal_id=?');$s->execute([$id]);$r=$s->fetch();if($r)$r['effective']=self::effective($r);return $r?:null;}
 private static function date(array $d,string $key,bool $required):?string{
  $v=Client::field($d,$key,10,$required);if($v==='')return null;$date=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$date||$date->format('Y-m-d')!==$v||$v<'1000-01-01')throw new \InvalidArgumentException('Informe datas válidas.');return $v;
 }
 private static function data(array $d):array{
  $title=Client::field($d,'title',160,true);$start=self::date($d,'start_date',true);$end=self::date($d,'end_date',false);$terms=Client::field($d,'terms',5000,false,true);
  if($end&&$end<$start)throw new \InvalidArgumentException('O vencimento não pode ser anterior ao início.');return [$title,$start,$end,$terms];
 }
 private static function history(PDO $db,int $id,array $a,string $text):void{$s=$db->prepare('INSERT INTO contract_history(contract_id,actor_id,actor_name,description) VALUES (?,?,?,?)');$s->execute([$id,$a['id'],$a['name'],$text]);}
 public static function save(int $id,int $revision,int $proposalId,array $d):int{
  $data=self::data($d);return Database::write(static function(PDO $db)use($id,$revision,$proposalId,$data):int{
   $a=Client::actor('contracts.manage');
   if($id){
    $old=self::find($id);if(!$old||(int)$old['revision']!==$revision||$old['status']!=='draft')throw new \InvalidArgumentException('Somente rascunhos atualizados podem ser editados.');
    $s=$db->prepare('UPDATE contracts SET title=?,start_date=?,end_date=?,terms=?,revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?');$s->execute([...$data,$id]);self::history($db,$id,$a,'Minuta atualizada. Condições da proposta original preservadas.');return $id;
   }
   $p=Proposal::find($proposalId);if(!$p||$p['status']!=='accepted'||self::forProposal($proposalId))throw new \InvalidArgumentException('A proposta deve estar aceita e ainda não possuir contrato.');
   $c=Client::forLead((int)$p['lead_id']);if(!$c||$c['status']!=='active')throw new \InvalidArgumentException('Vincule um cliente ativo ao lead antes de gerar o contrato.');
   $snapshot=['client'=>array_intersect_key($c,array_flip(['name','company','email','phone','document'])),'proposal'=>$p['snapshot'],'proposal_title'=>$p['title'],'items'=>array_map(static fn($i)=>array_intersect_key($i,array_flip(['title','description','quantity','unit_cents','total_cents'])),$p['items']),'subtotal_cents'=>(int)$p['subtotal_cents'],'discount_cents'=>(int)$p['discount_cents'],'total_cents'=>(int)$p['total_cents'],'delivery'=>$p['delivery'],'payment_terms'=>$p['payment_terms'],'terms'=>$p['terms'],'responded_at'=>$p['responded_at'],'response_name'=>$p['response_name']];
   $s=$db->prepare('INSERT INTO contracts(client_id,proposal_id,title,start_date,end_date,terms,snapshot,total_cents,created_by) VALUES (?,?,?,?,?,?,?,?,?)');
   $s->execute([(int)$c['id'],$proposalId,...$data,json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),(int)$p['total_cents'],$a['id']]);$id=(int)$db->lastInsertId();
   self::history($db,$id,$a,'Minuta gerada a partir da proposta '.Proposal::ref($proposalId).' aceita.');return $id;
  });
 }
 public static function change(int $id,int $revision,string $status,array $input):void{
  $reason=Client::field($input,'reason',1000,$status==='cancelled',true);
  Database::write(static function(PDO $db)use($id,$revision,$status,$reason):void{
   $a=Client::actor('contracts.manage');$c=self::find($id);$allowed=['draft'=>['active','cancelled'],'active'=>['completed','cancelled']];
   if(!$c||(int)$c['revision']!==$revision||!in_array($status,$allowed[$c['status']]??[],true))throw new \InvalidArgumentException('Transição inválida ou registro alterado. Recarregue a página.');
   if($status==='active'&&($c['client_status']!=='active'||($c['end_date']!==null&&$c['end_date']<Lead::today())))throw new \InvalidArgumentException('Cliente inativo ou período já vencido. Verifique a minuta.');
   if(in_array($status,['completed','cancelled'],true)){
    $project=WorkProject::forContract($id);
    if($project&&WorkProject::open($project))throw new \InvalidArgumentException('Encerre o projeto operacional vinculado antes de concluir ou cancelar o contrato.');
   }
   $dateField=$status==='active'?'activated_at':'closed_at';
   $s=$db->prepare("UPDATE contracts SET status=?,{$dateField}=UTC_TIMESTAMP(),revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?");$s->execute([$status,$id]);
   self::history($db,$id,$a,'Situação: '.self::STATUSES[$status].'.'.($reason!==''?' Motivo/observação: '.$reason:''));
  });
 }
 public static function listing(string $q,string $status,int $clientId,int $page):array{
  $w=[];$args=[];if($q!==''){$like=Client::like($q);$w[]="(t.title LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR c.company LIKE ? ESCAPE '!' OR CONCAT('CTR-',LPAD(t.id,GREATEST(5,LENGTH(t.id)),0))=?)";$args=[$like,$like,$like,strtoupper($q)];}
  if($clientId){$w[]='t.client_id=?';$args[]=$clientId;}
  if($status==='expired'){$w[]="t.status='active' AND t.end_date<?";$args[]=Lead::today();}
  elseif($status==='scheduled'){$w[]="t.status='active' AND t.start_date>?";$args[]=Lead::today();}
  elseif($status==='active'){$w[]="t.status='active' AND t.start_date<=? AND (t.end_date IS NULL OR t.end_date>=?)";$args[]=Lead::today();$args[]=Lead::today();}
  elseif(isset(self::STATUSES[$status])){$w[]='t.status=?';$args[]=$status;}
  elseif($status==='due'){$w[]="t.status='active' AND t.end_date>=? AND t.end_date<=?";$args[]=Lead::today();$args[]=(new \DateTimeImmutable(Lead::today()))->modify('+30 days')->format('Y-m-d');}
  return Client::paginate('contracts t JOIN clients c ON c.id=t.client_id','t.id,t.client_id,t.proposal_id,t.title,t.status,t.start_date,t.end_date,t.total_cents,c.name AS client_name',$w,$args,$page,'t.id DESC');
 }
 public static function stats():array{
  $out=array_fill_keys(array_keys(self::STATUSES),0);$out['due']=0;$today=Lead::today();$limit=(new \DateTimeImmutable($today))->modify('+30 days')->format('Y-m-d');
  $s=Database::pdo()->prepare("SELECT CASE WHEN status='active' AND end_date<? THEN 'expired' WHEN status='active' AND start_date>? THEN 'scheduled' ELSE status END AS stage,COUNT(*) AS n,SUM(CASE WHEN status='active' AND end_date BETWEEN ? AND ? THEN 1 ELSE 0 END) AS due FROM contracts GROUP BY stage");
  $s->execute([$today,$today,$today,$limit]);foreach($s as $r){$out[$r['stage']]=(int)$r['n'];$out['due']+=(int)$r['due'];}return $out;
 }
}
