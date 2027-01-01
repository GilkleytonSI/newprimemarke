<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
use PDO;
final class Expense{
 public const CATEGORIES=['hosting'=>'Hospedagem e domínios','software'=>'Softwares e assinaturas','marketing'=>'Marketing e publicidade','equipment'=>'Equipamentos','services'=>'Serviços e fornecedores','office'=>'Despesas administrativas','transport'=>'Transporte','telecom'=>'Internet e telefonia','taxes'=>'Tributos e taxas','other'=>'Outras despesas'];
 public const STATUSES=['pending'=>'Em aberto','partial'=>'Parcial','overdue'=>'Vencida','paid'=>'Paga','cancelled'=>'Cancelada'];
 public static function ref(int $id):string{return 'PAG-'.str_pad((string)$id,5,'0',STR_PAD_LEFT);}
 public static function paymentRef(int $id):string{return 'SAI-'.str_pad((string)$id,5,'0',STR_PAD_LEFT);}
 private static function exec(PDO $db,string $sql,array $args=[]):void{$s=$db->prepare($sql);$s->execute($args);}
 private static function event(PDO $db,int $plan,?int $bill,array $a,string $text):void{self::exec($db,'INSERT INTO finance_expense_history(plan_id,payable_id,actor_id,actor_name,description) VALUES (?,?,?,?,?)',[$plan,$bill,$a['id'],$a['name'],$text]);}
 public static function create(array $d):int{
  $desc=Client::field($d,'description',160,true);$supplier=Client::field($d,'supplier',160,true);$category=Client::field($d,'category',32,true);
  if(!isset(self::CATEGORIES[$category]))throw new \InvalidArgumentException('Selecione uma categoria válida.');
  $amount=Finance::cents($d,'amount');$issued=Finance::date($d,'issued_date');$first=Finance::date($d,'first_due');
  if($issued>Lead::today()||$first<$issued)throw new \InvalidArgumentException('Emissão não pode ser futura e o primeiro vencimento não pode ser anterior à emissão.');
  $count=Client::field($d,'installments',3,true);
  if(!preg_match('/^[1-9][0-9]{0,2}$/D',$count)||(int)$count>120||(int)$count>$amount)throw new \InvalidArgumentException('Informe de 1 a 120 parcelas com valor mínimo de R$ 0,01 cada.');
  $count=(int)$count;$notes=Client::field($d,'notes',2000,false,true);
  $key=Client::field($d,'request_key',64,true);
  if(!preg_match('/^[a-f0-9]{64}$/D',$key))throw new \InvalidArgumentException('Formulário inválido. Atualize a página.');
  $dates=[];for($i=0;$i<$count;$i++)$dates[]=Finance::monthDue($first,$i);
  return Database::write(static function(PDO $db)use($desc,$supplier,$category,$amount,$issued,$first,$count,$notes,$key,$dates):int{
   $a=Client::actor('finance.manage');
   $s=$db->prepare('SELECT id FROM finance_expense_plans WHERE request_key=?');$s->execute([$key]);if($s->fetchColumn())throw new \InvalidArgumentException('Esta despesa já foi registrada. Consulte a lista antes de criar outra.');
   self::exec($db,'INSERT INTO finance_expense_plans(request_key,description,supplier,category,total_cents,issued_date,first_due,installments,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?)',[$key,$desc,$supplier,$category,$amount,$issued,$first,$count,$notes,$a['id']]);$plan=(int)$db->lastInsertId();$firstId=0;
   $base=intdiv($amount,$count);$extra=$amount%$count;
   foreach($dates as $i=>$due){
    self::exec($db,'INSERT INTO finance_payables(plan_id,sequence_no,amount_cents,due_date) VALUES (?,?,?,?)',[$plan,$i+1,$base+($i<$extra?1:0),$due]);if($i===0)$firstId=(int)$db->lastInsertId();
   }
   self::event($db,$plan,null,$a,'Despesa registrada: '.Finance::money($amount).' em '.$count.' parcela(s).');return $firstId;
  });
 }
 private static function from():string{return 'finance_payables r JOIN finance_expense_plans f ON f.id=r.plan_id LEFT JOIN (SELECT payable_id,SUM(amount_cents) AS paid FROM finance_expense_payments WHERE reversed_at IS NULL GROUP BY payable_id) p ON p.payable_id=r.id';}
 private static function fields():string{return 'r.*,f.description,f.supplier,f.category,f.total_cents,f.issued_date,f.installments,f.notes,COALESCE(p.paid,0) AS paid';}
 public static function balance(array $r):int{return $r['cancelled']?0:(int)$r['amount_cents']-(int)$r['paid'];}
 public static function state(array $r):string{if($r['cancelled'])return 'cancelled';if(self::balance($r)===0)return 'paid';if($r['due_date']<Lead::today())return 'overdue';return (int)$r['paid']>0?'partial':'pending';}
 public static function find(int $id):?array{$s=Database::pdo()->prepare('SELECT '.self::fields().' FROM '.self::from().' WHERE r.id=?');$s->execute([$id]);return $s->fetch()?:null;}
 public static function listing(array $f,int $page):array{
  $w=[];$args=[];if(!empty($f['plan_id'])){$w[]='r.plan_id=?';$args[]=(int)$f['plan_id'];}
  if(!empty($f['q'])){$l=Client::like($f['q']);$w[]="(f.description LIKE ? ESCAPE '!' OR f.supplier LIKE ? ESCAPE '!' OR CONCAT('PAG-',LPAD(r.id,GREATEST(5,LENGTH(r.id)),0))=?)";array_push($args,$l,$l,strtoupper($f['q']));}
  if(isset(self::CATEGORIES[$f['category']??''])){$w[]='f.category=?';$args[]=$f['category'];}
  $s=$f['status']??'';$today=Lead::today();
  if($s==='cancelled')$w[]='r.cancelled=1';
  elseif($s==='paid')$w[]='r.cancelled=0 AND COALESCE(p.paid,0)=r.amount_cents';
  elseif($s==='overdue'){$w[]='r.cancelled=0 AND COALESCE(p.paid,0)<r.amount_cents AND r.due_date<?';$args[]=$today;}
  elseif($s==='partial'){$w[]='r.cancelled=0 AND COALESCE(p.paid,0)>0 AND COALESCE(p.paid,0)<r.amount_cents AND r.due_date>=?';$args[]=$today;}
  elseif($s==='pending'){$w[]='r.cancelled=0 AND COALESCE(p.paid,0)=0 AND r.due_date>=?';$args[]=$today;}
  elseif($s==='outstanding')$w[]='r.cancelled=0 AND COALESCE(p.paid,0)<r.amount_cents';
  foreach(['from'=>'>=','to'=>'<='] as $k=>$op)if(!empty($f[$k])){$w[]='r.due_date'.$op.'?';$args[]=$f[$k];}
  return Client::paginate(self::from(),self::fields(),$w,$args,$page,'CASE WHEN r.cancelled=0 AND COALESCE(p.paid,0)<r.amount_cents THEN 0 ELSE 1 END,r.due_date ASC,r.id ASC');
 }
 public static function stats():array{
  $db=Database::pdo();$today=Lead::today();$month=substr($today,0,7).'-01';$next=(new \DateTimeImmutable($month))->modify('+1 month')->format('Y-m-d');
  $s=$db->prepare('SELECT COALESCE(SUM(r.amount_cents),0) AS billed,COALESCE(SUM(COALESCE(p.paid,0)),0) AS paid,COALESCE(SUM(r.amount_cents-COALESCE(p.paid,0)),0) AS outstanding,COALESCE(SUM(CASE WHEN r.due_date<? THEN r.amount_cents-COALESCE(p.paid,0) ELSE 0 END),0) AS overdue,COALESCE(SUM(CASE WHEN r.due_date>=? AND r.due_date<? THEN r.amount_cents ELSE 0 END),0) AS month_due FROM '.self::from().' WHERE r.cancelled=0');$s->execute([$today,$month,$next]);$out=$s->fetch();
  $s=$db->prepare('SELECT COALESCE(SUM(amount_cents),0) FROM finance_expense_payments WHERE reversed_at IS NULL AND paid_date>=? AND paid_date<?');$s->execute([$month,$next]);$out['month_paid']=$s->fetchColumn();return array_map('intval',$out);
 }
 public static function categories():array{
  $today=Lead::today();$month=substr($today,0,7).'-01';$next=(new \DateTimeImmutable($month))->modify('+1 month')->format('Y-m-d');
  $s=Database::pdo()->prepare('SELECT f.category,SUM(p.amount_cents) AS paid FROM finance_expense_payments p JOIN finance_payables r ON p.payable_id=r.id JOIN finance_expense_plans f ON f.id=r.plan_id WHERE p.reversed_at IS NULL AND p.paid_date>=? AND p.paid_date<? GROUP BY f.category ORDER BY paid DESC,f.category');$s->execute([$month,$next]);return $s->fetchAll();
 }
 public static function payments(int $id,int $page):array{return Client::paginate('finance_expense_payments','*',['payable_id=?'],[$id],$page,'paid_date DESC,id DESC');}
 public static function history(int $plan,int $id,int $page):array{return Client::paginate('finance_expense_history','id,actor_name,description,created_at',['plan_id=?','(payable_id=? OR payable_id IS NULL)'],[$plan,$id],$page,'id DESC');}
 public static function action(int $id,int $rev,array $d):void{
  $action=Client::field($d,'action',20,true);
  Database::write(static function(PDO $db)use($id,$rev,$d,$action):void{
   $a=Client::actor('finance.manage');$r=self::find($id);if(!$r||(int)$r['revision']!==$rev)throw new \InvalidArgumentException('Conta alterada ou indisponível. Atualize a página.');
   $plan=(int)$r['plan_id'];$balance=self::balance($r);
   if($action==='payment'){
    if($r['cancelled']||$balance<=0)throw new \InvalidArgumentException('Conta cancelada ou já paga.');
    $amount=Finance::cents($d,'amount');$date=Finance::date($d,'paid_date');$method=Client::field($d,'method',20,true);$ref=Client::field($d,'reference',160);
    if($amount>$balance||$date>Lead::today()||$date<$r['issued_date']||!isset(Finance::METHODS[$method]))throw new \InvalidArgumentException('Confira valor (não superior ao saldo), data entre a emissão e hoje e forma de pagamento.');
    self::exec($db,'INSERT INTO finance_expense_payments(payable_id,amount_cents,paid_date,method,reference,recorded_by,recorded_name) VALUES (?,?,?,?,?,?,?)',[$id,$amount,$date,$method,$ref,$a['id'],$a['name']]);$desc='Pagamento '.self::paymentRef((int)$db->lastInsertId()).' de '.Finance::money($amount).' registrado em '.Lead::date($date).'.';
   }elseif($action==='reverse'){
    $p=Client::field($d,'payment_id',18,true);$reason=Client::field($d,'reason',500,true,true);if(!preg_match('/^[1-9][0-9]{0,17}$/D',$p))throw new \InvalidArgumentException('Pagamento inválido.');
    $s=$db->prepare('SELECT id,amount_cents,reversed_at FROM finance_expense_payments WHERE id=? AND payable_id=?');$s->execute([(int)$p,$id]);$payment=$s->fetch();if(!$payment||$payment['reversed_at']!==null)throw new \InvalidArgumentException('Pagamento indisponível ou já estornado.');
    self::exec($db,'UPDATE finance_expense_payments SET reversed_at=UTC_TIMESTAMP(),reversed_by=?,reversal_reason=? WHERE id=?',[$a['id'],$reason,$p]);$desc='Estorno interno de '.self::paymentRef((int)$p).' ('.Finance::money((int)$payment['amount_cents']).'). Motivo: '.$reason;
   }elseif($action==='reschedule'){
    if($r['cancelled']||$balance<=0)throw new \InvalidArgumentException('Somente contas com saldo em aberto podem ser reagendadas.');
    $date=Finance::date($d,'due_date');$reason=Client::field($d,'reason',500,true,true);if($date===$r['due_date']||$date<$r['issued_date'])throw new \InvalidArgumentException('Informe vencimento diferente e não anterior à emissão.');
    self::exec($db,'UPDATE finance_payables SET due_date=? WHERE id=?',[$date,$id]);$desc='Vencimento alterado de '.Lead::date($r['due_date']).' para '.Lead::date($date).'. Motivo: '.$reason;
   }elseif($action==='cancel'){
    if($r['cancelled']||(int)$r['paid']!==0)throw new \InvalidArgumentException('Só contas sem pagamentos válidos podem ser canceladas. Estorne antes se necessário.');
    $reason=Client::field($d,'reason',500,true,true);self::exec($db,'UPDATE finance_payables SET cancelled=1 WHERE id=?',[$id]);$desc='Conta cancelada. Motivo: '.$reason;
   }elseif($action==='reopen'){
    if(!$r['cancelled'])throw new \InvalidArgumentException('Somente contas canceladas podem ser reativadas.');
    $reason=Client::field($d,'reason',500,true,true);self::exec($db,'UPDATE finance_payables SET cancelled=0 WHERE id=?',[$id]);$desc='Conta reativada. Motivo: '.$reason;
   }else throw new \InvalidArgumentException('Operação inválida.');
   self::exec($db,'UPDATE finance_payables SET revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?',[$id]);self::event($db,$plan,$id,$a,$desc);
  });
 }
}
