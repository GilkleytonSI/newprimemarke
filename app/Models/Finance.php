<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
use PDO;
final class Finance{
 public const METHODS=['pix'=>'Pix','transfer'=>'Transferência','boleto'=>'Boleto','card'=>'Cartão','cash'=>'Dinheiro','other'=>'Outro'];
 public const KINDS=['fixed'=>'Valor contratado','monthly'=>'Mensalidade adicional','service'=>'Renovação de serviço'];
 public const STATUSES=['pending'=>'Em aberto','partial'=>'Parcial','overdue'=>'Vencida','paid'=>'Recebida','cancelled'=>'Cancelada'];
 public static function ref(int $id):string{return 'COB-'.str_pad((string)$id,5,'0',STR_PAD_LEFT);}
 public static function receiptRef(int $id):string{return 'REC-'.str_pad((string)$id,5,'0',STR_PAD_LEFT);}
 public static function money(int $v):string{return Proposal::money($v);}
 public static function cents(array $d,string $key):int{
  $v=Client::field($d,$key,18,true);if(!preg_match('/^(?:[0-9]{1,9})(?:[,.][0-9]{1,2})?$/D',$v))throw new \InvalidArgumentException('Informe um valor positivo sem separador de milhar (ex.: 1500,50).');
  $a=explode('.',str_replace(',','.',$v));$c=(int)$a[0]*100+(int)str_pad($a[1]??'',2,'0');if($c<1)throw new \InvalidArgumentException('O valor deve ser positivo.');return $c;
 }
 public static function date(array $d,string $key):string{
  $v=Client::field($d,$key,10,true);$dt=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$dt||$dt->format('Y-m-d')!==$v||$v<'1900-01-01'||$v>'9999-12-31')throw new \InvalidArgumentException('Informe uma data válida.');return $v;
 }
 private static function count(array $d,int $max):int{$v=Client::field($d,'count',3,true);if(!preg_match('/^[1-9][0-9]{0,2}$/D',$v)||(int)$v>$max)throw new \InvalidArgumentException('Informe uma quantidade entre 1 e '.$max.'.');return (int)$v;}
 public static function monthDue(string $first,int $offset):string{
  $base=new \DateTimeImmutable($first);$target=$base->modify('first day of this month')->modify('+'.$offset.' months');$day=min((int)$base->format('d'),(int)$target->format('t'));$result=$target->format('Y-m-').str_pad((string)$day,2,'0',STR_PAD_LEFT);if(strlen($result)!==10)throw new \InvalidArgumentException('Data fora do intervalo.');return $result;
 }
 private static function exec(PDO $db,string $sql,array $args=[]):void{$s=$db->prepare($sql);$s->execute($args);}
 private static function event(PDO $db,int $plan,?int $rid,array $actor,string $text):void{self::exec($db,'INSERT INTO finance_history(plan_id,receivable_id,actor_id,actor_name,description) VALUES (?,?,?,?,?)',[$plan,$rid,$actor['id'],$actor['name'],$text]);}
 private static function actor():array{return Client::actor('finance.manage');}
 public static function eligible(array $c):bool{return in_array($c['status'],['active','completed'],true)&&$c['client_status']==='active';}
 public static function contractOptions(string $q,int $page):array{
  $w=["t.status IN ('active','completed')","c.status='active'"];$args=[];if($q!==''){$l=Client::like($q);$w[]="(t.title LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR c.company LIKE ? ESCAPE '!')";$args=[$l,$l,$l];}
  return Client::paginate('contracts t JOIN clients c ON c.id=t.client_id','t.id,t.title,t.status,t.total_cents,c.name AS client_name',$w,$args,$page,'t.id DESC');
 }
 public static function plans(int $contract):array{
  $s=Database::pdo()->prepare('SELECT * FROM finance_plans WHERE contract_id=? ORDER BY kind');$s->execute([$contract]);$out=[];foreach($s as $p)$out[$p['kind']]=$p;return $out;
 }
 private static function plan(int $id):?array{$s=Database::pdo()->prepare('SELECT * FROM finance_plans WHERE id=?');$s->execute([$id]);return $s->fetch()?:null;}
 private static function insertReceivable(PDO $db,int $plan,int $seq,string $desc,int $cents,string $due):void{self::exec($db,'INSERT INTO finance_receivables(plan_id,sequence_no,description,amount_cents,due_date) VALUES (?,?,?,?,?)',[$plan,$seq,$desc,$cents,$due]);}
 private static function recurringAllowed(array $c):bool{return $c['status']==='active'&&$c['client_status']==='active'&&($c['end_date']===null||$c['end_date']>=Lead::today());}
 public static function canMonthly(array $c):bool{return self::recurringAllowed($c);}
 private static function generateMonthly(PDO $db,array $p,array $c,int $count,array $a):void{
  if(!self::recurringAllowed($c)||$p['paused'])throw new \InvalidArgumentException('Mensalidades exigem contrato ativo, não vencido, cliente ativo e plano não pausado.');
  $start=(int)$p['generated_count'];if($start+$count>1200)throw new \InvalidArgumentException('Limite de 1200 competências atingido.');
  // Validate entire batch before writing: no partial generation or duplicates.
  $dates=[];for($i=0;$i<$count;$i++){$date=self::monthDue($p['first_due'],$start+$i);if($date<$c['start_date']||($c['end_date']!==null&&$date>$c['end_date']))throw new \InvalidArgumentException('Uma das mensalidades estaria fora do período contratual. Reduza a quantidade.');$dates[]=$date;}
  foreach($dates as $i=>$date)self::insertReceivable($db,(int)$p['id'],$start+$i+1,$p['description'],(int)$p['amount_cents'],$date);
  self::exec($db,'UPDATE finance_plans SET generated_count=?,revision=revision+1 WHERE id=?',[$start+$count,$p['id']]);
  self::event($db,(int)$p['id'],null,$a,$count.' mensalidade(s) gerada(s), de '.Lead::date($dates[0]).' até '.Lead::date(end($dates)).'.');
 }
 public static function createPlan(int $contractId,int $contractRev,array $d):void{
  $kind=Client::field($d,'kind',15,true);if(!in_array($kind,['fixed','monthly'],true))throw new \InvalidArgumentException('Modalidade inválida. Renovações são geradas pelo módulo Serviços.');
  $first=self::date($d,'first_due');$count=self::count($d,$kind==='fixed'?120:24);
  $desc=$kind==='monthly'?Client::field($d,'description',160,true):'Parcela do valor contratado';
  $monthly=$kind==='monthly'?self::cents($d,'amount'):0;
  if($kind==='monthly'&&($d['agreed']??'')!=='1')throw new \InvalidArgumentException('Confirme que a mensalidade adicional foi acordada com o cliente.');
  Database::write(static function(PDO $db)use($contractId,$contractRev,$kind,$first,$count,$desc,$monthly):void{
   $a=self::actor();$c=Contract::find($contractId);
   if(!$c||!self::eligible($c)||(int)$c['revision']!==$contractRev)throw new \InvalidArgumentException('Contrato indisponível ou alterado. Atualize a página.');
   if(isset(self::plans($contractId)[$kind]))throw new \InvalidArgumentException('Já existe um plano desta modalidade neste contrato.');
   $amount=$kind==='fixed'?(int)$c['total_cents']:$monthly;
   if($amount<$count&&$kind==='fixed')throw new \InvalidArgumentException('Valor contratado insuficiente para esta quantidade de parcelas.');
   if($kind==='monthly'&&!self::recurringAllowed($c))throw new \InvalidArgumentException('O contrato deve estar ativo e não vencido.');
   self::exec($db,'INSERT INTO finance_plans(contract_id,kind,description,amount_cents,first_due,created_by) VALUES (?,?,?,?,?,?)',[$contractId,$kind,$desc,$amount,$first,$a['id']]);$pid=(int)$db->lastInsertId();
   if($kind==='monthly'){self::generateMonthly($db,self::plan($pid),$c,$count,$a);return;}
   $base=intdiv($amount,$count);$remainder=$amount%$count;
   for($i=0;$i<$count;$i++)self::insertReceivable($db,$pid,$i+1,$desc,$base+($i<$remainder?1:0),self::monthDue($first,$i));
   self::exec($db,'UPDATE finance_plans SET generated_count=? WHERE id=?',[$count,$pid]);self::event($db,$pid,null,$a,'Valor do contrato dividido em '.$count.' parcela(s): '.self::money($amount).'.');
  });
 }
 public static function planAction(int $contractId,int $pid,int $rev,array $d):void{
  $action=Client::field($d,'action',20,true);
  Database::write(static function(PDO $db)use($contractId,$pid,$rev,$action,$d):void{
   $a=self::actor();$p=self::plan($pid);$c=Contract::find($contractId);
   if(!$p||!$c||(int)$p['contract_id']!==$contractId||(int)$p['revision']!==$rev||$p['kind']!=='monthly')throw new \InvalidArgumentException('Plano indisponível ou alterado. Atualize a página.');
   if($action==='generate'){self::generateMonthly($db,$p,$c,self::count($d,24),$a);return;}
   if($action==='pause'&&!$p['paused']){$pause=1;}elseif($action==='resume'&&$p['paused']&&self::recurringAllowed($c)){$pause=0;}else throw new \InvalidArgumentException('Ação indisponível.');
   self::exec($db,'UPDATE finance_plans SET paused=?,revision=revision+1 WHERE id=?',[$pause,$pid]);self::event($db,$pid,null,$a,$pause?'Plano mensal pausado.':'Plano mensal reativado.');
  });
 }
 private static function from():string{return 'finance_receivables r JOIN finance_plans f ON f.id=r.plan_id JOIN contracts t ON t.id=f.contract_id JOIN clients c ON c.id=t.client_id LEFT JOIN (SELECT receivable_id,SUM(amount_cents) AS received FROM finance_payments WHERE reversed_at IS NULL GROUP BY receivable_id) p ON p.receivable_id=r.id';}
 private static function fields():string{return 'r.*,f.kind,f.contract_id,t.title AS contract_title,t.client_id,t.status AS contract_status,c.name AS client_name,COALESCE(p.received,0) AS received';}
 public static function state(array $r):string{if($r['cancelled'])return 'cancelled';if((int)$r['received']===(int)$r['amount_cents'])return 'paid';if($r['due_date']<Lead::today())return 'overdue';return (int)$r['received']>0?'partial':'pending';}
 public static function balance(array $r):int{return $r['cancelled']?0:(int)$r['amount_cents']-(int)$r['received'];}
 public static function find(int $id,?int $cid=null):?array{
  $s=Database::pdo()->prepare('SELECT '.self::fields().' FROM '.self::from().' WHERE r.id=?'.($cid!==null?' AND t.client_id=?':''));$s->execute($cid===null?[$id]:[$id,$cid]);return $s->fetch()?:null;
 }
 public static function listing(?int $cid,array $f,int $page):array{
  $w=[];$args=[];if($cid!==null){$w[]='t.client_id=?';$args[]=$cid;}elseif(!empty($f['client_id'])){$w[]='t.client_id=?';$args[]=(int)$f['client_id'];}
  if(!empty($f['contract_id'])){$w[]='t.id=?';$args[]=(int)$f['contract_id'];}
  if(!empty($f['q'])){$l=Client::like($f['q']);$w[]="(r.description LIKE ? ESCAPE '!' OR t.title LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR CONCAT('COB-',LPAD(r.id,GREATEST(5,LENGTH(r.id)),0))=?)";array_push($args,$l,$l,$l,strtoupper($f['q']));}
  if(isset(self::KINDS[$f['kind']??''])){$w[]='f.kind=?';$args[]=$f['kind'];}
  $s=$f['status']??'';$today=Lead::today();
  if($s==='cancelled')$w[]='r.cancelled=1';
  elseif($s==='paid')$w[]='r.cancelled=0 AND COALESCE(p.received,0)=r.amount_cents';
  elseif($s==='overdue'){$w[]='r.cancelled=0 AND COALESCE(p.received,0)<r.amount_cents AND r.due_date<?';$args[]=$today;}
  elseif($s==='partial'){$w[]='r.cancelled=0 AND COALESCE(p.received,0)>0 AND COALESCE(p.received,0)<r.amount_cents AND r.due_date>=?';$args[]=$today;}
  elseif($s==='pending'){$w[]='r.cancelled=0 AND COALESCE(p.received,0)=0 AND r.due_date>=?';$args[]=$today;}
  elseif($s==='outstanding')$w[]='r.cancelled=0 AND COALESCE(p.received,0)<r.amount_cents';
  foreach(['from'=>'>=','to'=>'<='] as $k=>$op)if(!empty($f[$k])){$w[]='r.due_date'.$op.'?';$args[]=$f[$k];}
  return Client::paginate(self::from(),self::fields(),$w,$args,$page,'r.due_date DESC,r.id DESC');
 }
 public static function stats(?int $cid=null):array{
  $db=Database::pdo();$today=Lead::today();$month=substr($today,0,7).'-01';$next=(new \DateTimeImmutable($month))->modify('+1 month')->format('Y-m-d');$scope=$cid!==null?' WHERE t.client_id=? AND r.cancelled=0':' WHERE r.cancelled=0';
  $s=$db->prepare('SELECT COALESCE(SUM(r.amount_cents),0) AS billed,COALESCE(SUM(COALESCE(p.received,0)),0) AS received,COALESCE(SUM(r.amount_cents-COALESCE(p.received,0)),0) AS outstanding,COALESCE(SUM(CASE WHEN r.due_date<? THEN r.amount_cents-COALESCE(p.received,0) ELSE 0 END),0) AS overdue,COALESCE(SUM(CASE WHEN r.due_date>=? AND r.due_date<? THEN r.amount_cents ELSE 0 END),0) AS month_due FROM '.self::from().$scope);$args=[$today,$month,$next];if($cid!==null)$args[]=$cid;$s->execute($args);$out=$s->fetch();
  $s=$db->prepare('SELECT COALESCE(SUM(pay.amount_cents),0) FROM finance_payments pay JOIN finance_receivables r ON r.id=pay.receivable_id JOIN finance_plans f ON f.id=r.plan_id JOIN contracts t ON t.id=f.contract_id WHERE pay.reversed_at IS NULL AND pay.paid_date>=? AND pay.paid_date<?'.($cid!==null?' AND t.client_id=?':''));$args=[$month,$next];if($cid!==null)$args[]=$cid;$s->execute($args);$out['month_received']=$s->fetchColumn();return array_map('intval',$out);
 }
 public static function payments(int $id,?int $cid,int $page):array{
  $w=['pay.receivable_id=?'];$args=[$id];if($cid!==null){$w[]='t.client_id=?';$args[]=$cid;}
  $cols=$cid===null?'pay.*':'pay.id,pay.amount_cents,pay.paid_date,pay.method,pay.reversed_at';
  return Client::paginate('finance_payments pay JOIN finance_receivables r ON r.id=pay.receivable_id JOIN finance_plans f ON f.id=r.plan_id JOIN contracts t ON t.id=f.contract_id',$cols,$w,$args,$page,'pay.paid_date DESC,pay.id DESC');
 }
 public static function history(int $pid,?int $rid,int $page):array{
  $w=['plan_id=?'];$args=[$pid];if($rid!==null){$w[]='receivable_id=?';$args[]=$rid;}
  return Client::paginate('finance_history','id,actor_name,description,created_at',$w,$args,$page,'id DESC');
 }
 public static function receipt(int $payId,?int $cid=null):?array{
  $s=Database::pdo()->prepare('SELECT pay.id,pay.amount_cents,pay.paid_date,pay.method,pay.snapshot,pay.reversed_at,pay.receivable_id FROM finance_payments pay JOIN finance_receivables r ON r.id=pay.receivable_id JOIN finance_plans f ON f.id=r.plan_id JOIN contracts t ON t.id=f.contract_id WHERE pay.id=?'.($cid!==null?' AND t.client_id=?':''));$s->execute($cid===null?[$payId]:[$payId,$cid]);$p=$s->fetch();if(!$p)return null;$p['snapshot']=json_decode($p['snapshot'],true,512,JSON_THROW_ON_ERROR);return $p;
 }
 public static function receivableAction(int $id,int $rev,array $d):void{
  $action=Client::field($d,'action',20,true);
  Database::write(static function(PDO $db)use($id,$rev,$d,$action):void{
   $a=self::actor();$r=self::find($id);if(!$r||(int)$r['revision']!==$rev)throw new \InvalidArgumentException('Cobrança alterada ou indisponível. Atualize a página.');
   $desc='';$plan=(int)$r['plan_id'];$balance=self::balance($r);
   if($action==='payment'){
    if($r['cancelled']||$balance<=0)throw new \InvalidArgumentException('Cobrança cancelada ou já recebida.');
    $amount=self::cents($d,'amount');$date=self::date($d,'paid_date');$method=Client::field($d,'method',20,true);$ref=Client::field($d,'reference',160);
    if($amount>$balance||$date>Lead::today()||!isset(self::METHODS[$method]))throw new \InvalidArgumentException('Confira valor (não pode exceder o saldo), data não futura e meio de recebimento.');
    $c=Contract::find((int)$r['contract_id']);$client=$c['snapshot']['client'];$issuer=$c['snapshot']['proposal']['issuer'];
    $snapshot=['payer'=>array_intersect_key($client,array_flip(['name','company','document'])),'issuer'=>array_intersect_key($issuer,array_flip(['name','email','phone','site'])),'contract_id'=>$r['contract_id'],'contract_title'=>$r['contract_title'],'description'=>$r['description'],'sequence_no'=>$r['sequence_no'],'due_date'=>$r['due_date'],'charge_cents'=>(int)$r['amount_cents'],'balance_after'=>$balance-$amount];
    self::exec($db,'INSERT INTO finance_payments(receivable_id,amount_cents,paid_date,method,reference,snapshot,recorded_by,recorded_name) VALUES (?,?,?,?,?,?,?,?)',[$id,$amount,$date,$method,$ref,json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$a['id'],$a['name']]);$payId=(int)$db->lastInsertId();$desc='Recebimento '.self::receiptRef($payId).' de '.self::money($amount).' registrado em '.Lead::date($date).'.';
   }elseif($action==='reverse'){
    $p=Client::field($d,'payment_id',18,true);$reason=Client::field($d,'reason',500,true,true);if(!preg_match('/^[1-9][0-9]{0,17}$/D',$p))throw new \InvalidArgumentException('Recebimento inválido.');
    $s=$db->prepare('SELECT id,amount_cents,reversed_at FROM finance_payments WHERE id=? AND receivable_id=?');$s->execute([(int)$p,$id]);$payment=$s->fetch();if(!$payment||$payment['reversed_at']!==null)throw new \InvalidArgumentException('Recebimento indisponível ou já estornado.');
    self::exec($db,'UPDATE finance_payments SET reversed_at=UTC_TIMESTAMP(),reversed_by=?,reversal_reason=? WHERE id=?',[$a['id'],$reason,$p]);$desc='Estorno de '.self::receiptRef((int)$p).' ('.self::money((int)$payment['amount_cents']).'). Motivo: '.$reason;
   }elseif($action==='reschedule'){
    if($r['cancelled']||$balance<=0)throw new \InvalidArgumentException('Só cobranças com saldo em aberto podem ser reagendadas.');
    $date=self::date($d,'due_date');$reason=Client::field($d,'reason',500,true,true);if($date===$r['due_date'])throw new \InvalidArgumentException('Informe um vencimento diferente.');
    self::exec($db,'UPDATE finance_receivables SET due_date=? WHERE id=?',[$date,$id]);$desc='Vencimento alterado de '.Lead::date($r['due_date']).' para '.Lead::date($date).'. Motivo: '.$reason;
   }elseif($action==='cancel'){
    if($r['cancelled']||(int)$r['received']!==0)throw new \InvalidArgumentException('Só cobranças sem recebimentos válidos podem ser canceladas. Estorne antes se necessário.');
    $reason=Client::field($d,'reason',500,true,true);self::exec($db,'UPDATE finance_receivables SET cancelled=1 WHERE id=?',[$id]);$desc='Cobrança cancelada. Motivo: '.$reason;
   }elseif($action==='reopen'){
    if(!$r['cancelled']||!in_array($r['contract_status'],['active','completed'],true))throw new \InvalidArgumentException('Cobrança indisponível para reativação.');
    $reason=Client::field($d,'reason',500,true,true);self::exec($db,'UPDATE finance_receivables SET cancelled=0 WHERE id=?',[$id]);$desc='Cobrança reativada. Motivo: '.$reason;
   }else throw new \InvalidArgumentException('Operação inválida.');
   self::exec($db,'UPDATE finance_receivables SET revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?',[$id]);self::event($db,$plan,$id,$a,$desc);
  });
 }
}
