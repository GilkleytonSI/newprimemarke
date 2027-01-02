<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;
use PDO;
use InvalidArgumentException;
use DateTimeImmutable;

final class RecurringService {
    public const KINDS=['hosting'=>'Hospedagem','domain'=>'Domínio','maintenance'=>'Manutenção','support'=>'Suporte técnico','license'=>'Licenciamento de sistema','links'=>'Manutenção de página de links','other'=>'Outro serviço'];
    public const CYCLES=[1=>'Mensal',3=>'Trimestral',6=>'Semestral',12=>'Anual'];
    public const STATUSES=['active'=>'Ativo','paused'=>'Suspenso','cancelled'=>'Cancelado'];
    public const STATES=['active'=>'Ativo','scheduled'=>'A iniciar','due'=>'Renova em até 30 dias','overdue'=>'Renovação atrasada','paused'=>'Suspenso','cancelled'=>'Cancelado','inactive_client'=>'Cliente inativo'];
    private const FROM='recurring_services s JOIN clients c ON c.id=s.client_id LEFT JOIN contracts t ON t.id=s.contract_id LEFT JOIN users u ON u.id=s.owner_id';
    private const PUBLIC_FIELDS='s.id,s.title,s.kind,s.resource_label,s.cycle_months,s.start_date,s.next_due,s.charge_cents,s.status,s.public_note,c.status client_status';
    public const PORTAL_SCOPE="s.client_id=? AND s.portal_visible=1 AND c.status='active'";
    public static function ref(int $id):string{return 'SRV-'.str_pad((string)$id,5,'0',STR_PAD_LEFT);}
    public static function today():string{return Lead::today();}
    public static function horizon():string{return (new DateTimeImmutable(self::today()))->modify('+30 days')->format('Y-m-d');}
    public static function id(string $v):int{return preg_match('/^[1-9][0-9]{0,17}$/D',$v)?(int)$v:0;}
    private static function rows(string $sql,array $args=[]):array{$s=Database::pdo()->prepare($sql);$s->execute($args);return $s->fetchAll();}
    private static function exec(PDO $db,string $sql,array $args=[]):void{$s=$db->prepare($sql);$s->execute($args);}
    private static function event(PDO $db,int $id,array $a,string $desc):void{self::exec($db,'INSERT INTO service_history(service_id,actor_id,actor_name,description) VALUES (?,?,?,?)',[$id,$a['id'],$a['name'],$desc]);}
    private static function actor():array{return Client::actor('services.manage');}
    private static function choice(array $d,string $k,array $options):string{$v=Client::field($d,$k,32,true);if(!isset($options[$v]))throw new InvalidArgumentException('Opção inválida.');return $v;}
    private static function optId(array $d,string $key):?int{$v=Client::field($d,$key,18);if($v==='')return null;if(!self::id($v))throw new InvalidArgumentException('Identificador inválido.');return self::id($v);}
    private static function billId(array $d,string $k,string $prefix):int{
        $v=strtoupper(Client::field($d,$k,25,true));
        if(str_starts_with($v,$prefix.'-'))$v=substr($v,4);
        $v=ltrim($v,'0');$id=self::id($v);
        if(!$id)throw new InvalidArgumentException('Informe o número ou protocolo do lançamento.');
        return $id;
    }
    public static function cents(array $d,string $k):int{
        $v=Client::field($d,$k,18,true);
        if(!preg_match('/^[0-9]{1,9}(?:[,.][0-9]{1,2})?$/D',$v))throw new InvalidArgumentException('Informe valores sem separador de milhar, ex.: 120,00.');
        $a=explode('.',str_replace(',','.',$v));return (int)$a[0]*100+(int)str_pad($a[1]??'',2,'0');
    }
    private static function date(array $d,string $k):string{
        $v=Finance::date($d,$k);if($v<'2000-01-01'||$v>'2100-12-31')throw new InvalidArgumentException('Informe uma data entre 2000 e 2100.');return $v;
    }
    public static function nextDate(string $due,int $cycle,int $anchor):string{
        if(!isset(self::CYCLES[$cycle])||$anchor<1||$anchor>31)throw new InvalidArgumentException('Periodicidade inválida.');
        $base=(new DateTimeImmutable($due))->modify('first day of this month')->modify('+'.$cycle.' months');
        $next=$base->format('Y-m-').str_pad((string)min($anchor,(int)$base->format('t')),2,'0',STR_PAD_LEFT);
        if($next>'2100-12-31')throw new InvalidArgumentException('Próxima renovação fora do intervalo permitido.');return $next;
    }
    public static function state(array $r):string{
        if($r['status']!=='active')return $r['status'];
        if($r['client_status']!=='active')return 'inactive_client';
        if($r['start_date']>self::today())return 'scheduled';
        if($r['next_due']<self::today())return 'overdue';
        return $r['next_due']<=self::horizon()?'due':'active';
    }
    public static function find(int $id,?int $client=null):?array{
        $fields=$client===null?'s.*,c.name client_name,c.status client_status,t.title contract_title,t.status contract_status,u.name owner_name':self::PUBLIC_FIELDS;
        $r=self::rows('SELECT '.$fields.' FROM '.self::FROM.' WHERE s.id=?'.($client===null?'':' AND '.self::PORTAL_SCOPE),$client===null?[$id]:[$id,$client]);return $r[0]??null;
    }
    public static function users():array{return self::rows("SELECT id,name,active FROM users WHERE role IN ('admin','superadmin') ORDER BY name,id");}
    public static function contracts(int $client):array{return self::rows('SELECT id,title,status,start_date,end_date FROM contracts WHERE client_id=? ORDER BY id DESC',[$client]);}
    public static function listing(?int $client,array $filters,int $page):array{
        $w=[];$args=[];
        if($client!==null){$w[]=self::PORTAL_SCOPE;$args[]=$client;}
        else{foreach(['client_id','contract_id','owner_id'] as $key)if(!empty($filters[$key])){$w[]='s.'.$key.'=?';$args[]=$filters[$key];}}
        if(!empty($filters['q'])){$like=Client::like($filters['q']);$w[]="(s.title LIKE ? ESCAPE '!' OR s.resource_label LIKE ? ESCAPE '!'".($client===null?" OR c.name LIKE ? ESCAPE '!' OR s.supplier LIKE ? ESCAPE '!'":"").' OR s.id=?)';$args[]=$like;$args[]=$like;if($client===null){$args[]=$like;$args[]=$like;}$args[]=self::id(ltrim(preg_replace('/^SRV-/i','',$filters['q']),'0'));}
        $k=$filters['kind']??'';if(isset(self::KINDS[$k])){$w[]='s.kind=?';$args[]=$k;}
        $state=$filters['status']??'';$today=self::today();$h=self::horizon();
        if(in_array($state,['paused','cancelled'],true)){$w[]='s.status=?';$args[]=$state;}
        elseif($state==='inactive_client')$w[]="s.status='active' AND c.status<>'active'";
        elseif(in_array($state,['active','scheduled','due','overdue'],true)){
            $w[]="s.status='active' AND c.status='active'";
            if($state==='scheduled'){$w[]='s.start_date>?';$args[]=$today;}
            else{$w[]='s.start_date<=?';$args[]=$today;
                if($state==='active'){$w[]='s.next_due>?';$args[]=$h;}
                elseif($state==='overdue'){$w[]='s.next_due<?';$args[]=$today;}
                else{$w[]='s.next_due BETWEEN ? AND ?';array_push($args,$today,$h);}
            }
        }
        $fields=$client===null?'s.*,c.name client_name,c.status client_status,t.title contract_title,u.name owner_name':self::PUBLIC_FIELDS;
        return Client::paginate(self::FROM,$fields,$w,$args,$page,"CASE WHEN s.status='active' THEN 0 ELSE 1 END,s.next_due,s.id");
    }
    public static function stats():array{
        $today=self::today();$h=self::horizon();
        // Active commercial portfolio only, not cash receipts: monthly/annual normalization by cycle.
        $rows=self::rows("SELECT s.kind,COUNT(*) total,COALESCE(SUM(s.charge_cents*1.0/s.cycle_months),0) mrr,COALESCE(SUM(s.charge_cents*12/s.cycle_months),0) arr,COALESCE(SUM(s.cost_cents*1.0/s.cycle_months),0) cost_month,COALESCE(SUM(CASE WHEN s.next_due<? THEN 1 ELSE 0 END),0) overdue,COALESCE(SUM(CASE WHEN s.next_due BETWEEN ? AND ? THEN 1 ELSE 0 END),0) due FROM recurring_services s JOIN clients c ON c.id=s.client_id WHERE s.status='active' AND c.status='active' AND s.start_date<=? GROUP BY s.kind",[$today,$today,$h,$today]);
        $result=['total'=>0,'mrr'=>0,'arr'=>0,'cost_month'=>0,'overdue'=>0,'due'=>0,'breakdown'=>[]];$m=0.0;$a=0.0;$cost=0.0;
        foreach($rows as $r){$result['total']+=(int)$r['total'];$result['overdue']+=(int)$r['overdue'];$result['due']+=(int)$r['due'];$m+=(float)$r['mrr'];$a+=(float)$r['arr'];$cost+=(float)$r['cost_month'];$result['breakdown'][]=['kind'=>$r['kind'],'total'=>(int)$r['total'],'mrr'=>(int)round((float)$r['mrr'])];}
        $result['mrr']=(int)round($m);$result['arr']=(int)round($a);$result['cost_month']=(int)round($cost);return $result;
    }
    public static function defaults(int $client,int $contract=0):array{return ['id'=>0,'revision'=>0,'request_key'=>bin2hex(random_bytes(32)),'client_id'=>$client,'contract_id'=>$contract?:null,'owner_id'=>null,'title'=>'','kind'=>'maintenance','resource_label'=>'','supplier'=>'','cycle_months'=>1,'start_date'=>self::today(),'next_due'=>self::today(),'charge_cents'=>0,'cost_cents'=>0,'status'=>'active','portal_visible'=>0,'public_note'=>'','internal_notes'=>''];}
    public static function save(int $id,int $rev,int $client,array $d):int{
        $title=Client::field($d,'title',160,true);$kind=self::choice($d,'kind',self::KINDS);$resource=Client::field($d,'resource_label',200);$supplier=Client::field($d,'supplier',160);
        $cycle=(int)self::choice($d,'cycle_months',self::CYCLES);$start=self::date($d,'start_date');$due=self::date($d,'next_due');if($due<$start)throw new InvalidArgumentException('A próxima renovação não pode anteceder o início.');
        $charge=self::cents($d,'charge');$cost=self::cents($d,'cost');$contract=self::optId($d,'contract_id');$owner=self::optId($d,'owner_id');$notes=Client::field($d,'internal_notes',5000,false,true);$public=Client::field($d,'public_note',3000,false,true);
        $visible=Client::field($d,'portal_visible',1);if(!in_array($visible,['','1'],true))throw new InvalidArgumentException('Publicação inválida.');
        $key=Client::field($d,'request_key',64,true);if(!preg_match('/^[a-f0-9]{64}$/D',$key))throw new InvalidArgumentException('Formulário inválido.');
        $reason=Client::field($d,'reason',500,false,true);
        return Database::write(static function(PDO $db)use($id,$rev,$client,$title,$kind,$resource,$supplier,$cycle,$start,$due,$charge,$cost,$contract,$owner,$notes,$public,$visible,$key,$reason):int{
            $a=self::actor();$old=$id?self::find($id):null;$c=Client::find($client);
            if(!$c||($id&&(!$old||(int)$old['revision']!==$rev||(int)$old['client_id']!==$client)))throw new InvalidArgumentException('Registro indisponível ou alterado. Recarregue a página.');
            if(!$id&&$c['status']!=='active')throw new InvalidArgumentException('Selecione um cliente ativo.');
            if($old&&$old['status']==='cancelled')throw new InvalidArgumentException('Serviço cancelado não pode ser editado.');
            if($contract){$r=Contract::find($contract);if(!$r||(int)$r['client_id']!==$client)throw new InvalidArgumentException('O contrato deve pertencer ao cliente selecionado.');}
            if($owner){$u=self::rows("SELECT id,active FROM users WHERE id=? AND role IN ('admin','superadmin')",[$owner]);if(!$u||(!$u[0]['active']&&(!$old||(int)$old['owner_id']!==$owner)))throw new InvalidArgumentException('Selecione um responsável administrativo ativo.');}
            if($visible==='1'&&$c['status']!=='active')throw new InvalidArgumentException('Cliente inativo não pode receber publicação.');
            $anchor=$old&&$old['next_due']===$due?(int)$old['anchor_day']:(int)substr($due,8,2);
            if($old){
                $last=self::rows('SELECT MAX(cycle_due) last_due,MIN(cycle_due) first_due FROM service_renewals WHERE service_id=?',[$id])[0];
                if($last['last_due']!==null&&($due<=$last['last_due']||$start>$last['first_due']))throw new InvalidArgumentException('Não altere datas para sobrepor uma renovação já registrada.');
                if(($old['next_due']!==$due||(int)$old['cycle_months']!==$cycle||$old['start_date']!==$start||$old['charge_cents']!=$charge||$old['cost_cents']!=$cost)&&$reason==='')throw new InvalidArgumentException('Informe o motivo para alterar datas, periodicidade ou valores.');
                $vals=['contract_id'=>$contract,'owner_id'=>$owner,'title'=>$title,'kind'=>$kind,'resource_label'=>$resource,'supplier'=>$supplier,'cycle_months'=>$cycle,'anchor_day'=>$anchor,'start_date'=>$start,'next_due'=>$due,'charge_cents'=>$charge,'cost_cents'=>$cost,'portal_visible'=>$visible==='1'?1:0,'public_note'=>$public,'internal_notes'=>$notes];
                $changed=[];$labels=['contract_id'=>'contrato','owner_id'=>'responsável','title'=>'título','kind'=>'tipo','resource_label'=>'identificador','supplier'=>'fornecedor','cycle_months'=>'periodicidade','anchor_day'=>'dia-base','start_date'=>'início','next_due'=>'renovação','charge_cents'=>'valor cobrado','cost_cents'=>'custo','portal_visible'=>'visibilidade','public_note'=>'mensagem pública','internal_notes'=>'notas internas'];
                foreach($vals as $k=>$v)if((string)$v!==(string)$old[$k])$changed[]=$labels[$k];
                self::exec($db,'UPDATE recurring_services SET '.implode(',',array_map(static fn($k)=>$k.'=?',array_keys($vals))).',revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?',[...array_values($vals),$id]);
                self::event($db,$id,$a,'Cadastro atualizado: '.($changed?implode(', ',$changed):'sem mudança de campos').'.'.($reason!==''?' Motivo: '.$reason:''));
            }else{
                if(self::rows('SELECT id FROM recurring_services WHERE request_key=?',[$key]))throw new InvalidArgumentException('Este formulário já foi salvo. Consulte a lista de serviços.');
                self::exec($db,'INSERT INTO recurring_services(request_key,client_id,contract_id,owner_id,title,kind,resource_label,supplier,cycle_months,anchor_day,start_date,next_due,charge_cents,cost_cents,portal_visible,public_note,internal_notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[$key,$client,$contract,$owner,$title,$kind,$resource,$supplier,$cycle,$anchor,$start,$due,$charge,$cost,$visible==='1'?1:0,$public,$notes,$a['id']]);$id=(int)$db->lastInsertId();self::event($db,$id,$a,'Serviço cadastrado.');
            }
            return $id;
        });
    }
    public static function history(int $id,int $page):array{return Client::paginate('service_history','actor_name,description,created_at',['service_id=?'],[$id],$page,'id DESC');}
    public static function renewals(int $id,?int $client,int $page):array{
        // Portal never selects supplier cost, notes, actor or linked payable.
        $fields=$client===null?'r.*':'r.cycle_due,r.renewed_on,r.next_due,r.cycle_months,r.charge_cents,r.receivable_id';
        $scope=$client===null?['r.service_id=?']:['r.service_id=?',self::PORTAL_SCOPE];
        return Client::paginate('service_renewals r JOIN recurring_services s ON s.id=r.service_id JOIN clients c ON c.id=s.client_id',$fields,$scope,$client===null?[$id]:[$id,$client],$page,'r.cycle_due DESC,r.id DESC');
    }
    public static function status(int $id,int $revision,array $d):void{
        $status=self::choice($d,'status',self::STATUSES);$reason=Client::field($d,'reason',500,true,true);
        Database::write(static function(PDO $db)use($id,$revision,$status,$reason):void{
            $a=self::actor();$r=self::find($id);$allowed=['active'=>['paused','cancelled'],'paused'=>['active','cancelled']];
            if(!$r||(int)$r['revision']!==$revision||!in_array($status,$allowed[$r['status']]??[],true)||($status==='active'&&$r['client_status']!=='active'))throw new InvalidArgumentException('Ação indisponível ou registro alterado.');
            self::exec($db,'UPDATE recurring_services SET status=?,revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?',[$status,$id]);self::event($db,$id,$a,'Situação: '.self::STATUSES[$r['status']].' → '.self::STATUSES[$status].'. Motivo: '.$reason);
        });
    }
    // One dedicated financial plan per contract. Existing fixed/monthly plans remain untouched.
    private static function newCharge(PDO $db,array $r,int $amount,string $due,array $a):int{
        $contract=(int)$r['contract_id'];$c=$contract?Contract::find($contract):null;
        if(!$c||(int)$c['client_id']!==(int)$r['client_id']||!Finance::canMonthly($c)||$due<$c['start_date']||($c['end_date']!==null&&$due>$c['end_date'])||$r['next_due']<$c['start_date']||($c['end_date']!==null&&$r['next_due']>$c['end_date']))throw new InvalidArgumentException('Para emitir cobrança, vincule um contrato ativo e não vencido que cubra a competência e o vencimento.');
        if($amount<1)throw new InvalidArgumentException('Valor de cobrança deve ser positivo.');
        $p=self::rows("SELECT id,generated_count FROM finance_plans WHERE contract_id=? AND kind='service'",[$contract]);
        if($p){$pid=(int)$p[0]['id'];$seq=(int)$p[0]['generated_count']+1;}
        else{self::exec($db,"INSERT INTO finance_plans(contract_id,kind,description,amount_cents,first_due,created_by) VALUES (?,'service','Renovações de serviços',0,?,?)",[$contract,$due,$a['id']]);$pid=(int)$db->lastInsertId();$seq=1;}
        $desc=mb_substr(self::ref((int)$r['id']).' · '.$r['title'].' · '.$r['next_due'],0,160);
        self::exec($db,'INSERT INTO finance_receivables(plan_id,sequence_no,description,amount_cents,due_date) VALUES (?,?,?,?,?)',[$pid,$seq,$desc,$amount,$due]);$rid=(int)$db->lastInsertId();
        self::exec($db,'UPDATE finance_plans SET generated_count=?,amount_cents=amount_cents+?,revision=revision+1 WHERE id=?',[$seq,$amount,$pid]);
        self::exec($db,'INSERT INTO finance_history(plan_id,receivable_id,actor_id,actor_name,description) VALUES (?,?,?,?,?)',[$pid,$rid,$a['id'],$a['name'],'Cobrança emitida pela renovação de '.self::ref((int)$r['id']).', competência '.$r['next_due'].'.']);
        return $rid;
    }
    private static function newExpense(PDO $db,array $r,int $amount,string $due,array $a):int{
        if($amount<1||$r['supplier']===''||$due<self::today())throw new InvalidArgumentException('Nova despesa exige fornecedor, custo positivo e vencimento não anterior à emissão de hoje.');
        $key=hash('sha256','service-renewal:'.$r['id'].':'.$r['next_due']);
        $category=in_array($r['kind'],['hosting','domain'],true)?'hosting':($r['kind']==='license'?'software':'services');
        $desc=mb_substr(self::ref((int)$r['id']).' · '.$r['title'].' · '.$r['next_due'],0,160);
        self::exec($db,'INSERT INTO finance_expense_plans(request_key,description,supplier,category,total_cents,issued_date,first_due,installments,notes,created_by) VALUES (?,?,?,?,?,?,?,1,?,?)',[$key,$desc,$r['supplier'],$category,$amount,self::today(),$due,'Gerada pelo Bloco 21.',$a['id']]);$pid=(int)$db->lastInsertId();
        self::exec($db,'INSERT INTO finance_payables(plan_id,sequence_no,amount_cents,due_date) VALUES (?,1,?,?)',[$pid,$amount,$due]);$bid=(int)$db->lastInsertId();
        self::exec($db,'INSERT INTO finance_expense_history(plan_id,payable_id,actor_id,actor_name,description) VALUES (?,?,?,?,?)',[$pid,$bid,$a['id'],$a['name'],'Despesa emitida pela renovação de '.self::ref((int)$r['id']).'.']);return $bid;
    }
    public static function renew(int $id,int $rev,array $d):void{
        $charge=self::cents($d,'charge');$cost=self::cents($d,'cost');$note=Client::field($d,'note',500,false,true);
        $modes=['none'=>1,'generate'=>1,'link'=>1];$cm=self::choice($d,'charge_mode',$modes);$em=self::choice($d,'expense_mode',$modes);
        if(($d['confirm']??null)!=='1')throw new InvalidArgumentException('Confirme a renovação e a ausência de cobrança duplicada.');
        Database::write(static function(PDO $db)use($id,$rev,$charge,$cost,$note,$cm,$em,$d):void{
            $a=self::actor();$r=self::find($id);
            if(!$r||(int)$r['revision']!==$rev||$r['status']!=='active'||$r['client_status']!=='active'||$r['start_date']>self::today())throw new InvalidArgumentException('Renovação exige serviço e cliente ativos, já iniciados, e revisão atual.');
            $due=$r['next_due'];$next=self::nextDate($due,(int)$r['cycle_months'],(int)$r['anchor_day']);
            if(self::rows('SELECT id FROM service_renewals WHERE service_id=? AND cycle_due=?',[$id,$due]))throw new InvalidArgumentException('Esta competência já foi renovada.');
            if($cm!=='none'||$em!=='none')Client::actor('finance.manage');
            $rid=null;$bid=null;
            if($cm==='generate')$rid=self::newCharge($db,$r,$charge,self::date($d,'charge_due'),$a);
            elseif($cm==='link'){
                $rid=self::billId($d,'receivable_id','COB');$bill=$rid?Finance::find($rid,(int)$r['client_id']):null;
                if(!$bill||$bill['cancelled']||$charge<1||(int)$bill['amount_cents']!==$charge||($r['contract_id']&&(int)$bill['contract_id']!==(int)$r['contract_id'])||self::rows('SELECT id FROM service_renewals WHERE receivable_id=?',[$rid]))throw new InvalidArgumentException('Cobrança inválida: confira cliente, contrato, valor, cancelamento e vínculo prévio.');
            }
            if($em==='generate')$bid=self::newExpense($db,$r,$cost,self::date($d,'expense_due'),$a);
            elseif($em==='link'){
                $bid=self::billId($d,'payable_id','PAG');$bill=$bid?Expense::find($bid):null;
                if(!$bill||$bill['cancelled']||$cost<1||(int)$bill['amount_cents']!==$cost||($r['supplier']!==''&&mb_strtolower(trim($bill['supplier']))!==mb_strtolower(trim($r['supplier'])))||self::rows('SELECT id FROM service_renewals WHERE payable_id=?',[$bid]))throw new InvalidArgumentException('Despesa inválida: confira valor, fornecedor, cancelamento e vínculo prévio.');
            }
            self::exec($db,'INSERT INTO service_renewals(service_id,cycle_due,renewed_on,next_due,cycle_months,charge_cents,cost_cents,charge_mode,expense_mode,receivable_id,payable_id,actor_id,actor_name,note) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[$id,$due,self::today(),$next,$r['cycle_months'],$charge,$cost,$cm,$em,$rid,$bid,$a['id'],$a['name'],$note]);
            self::exec($db,'UPDATE recurring_services SET next_due=?,charge_cents=?,cost_cents=?,revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?',[$next,$charge,$cost,$id]);
            self::event($db,$id,$a,'Renovação da competência '.$due.' registrada. Próxima: '.$next.'. Valor: '.Finance::money($charge).'; custo: '.Finance::money($cost).'.'.($rid?' Cobrança '.($cm==='generate'?'gerada ':'vinculada ').Finance::ref($rid).'.':' Sem nova cobrança.').($bid?' Despesa '.($em==='generate'?'gerada ':'vinculada ').Expense::ref($bid).'.':' Sem nova despesa.').($note!==''?' Observação: '.$note:''));
        });
    }
    public static function chargeOrigin(int $id,?int $client=null):?array{
        $sql='SELECT s.id,s.title,r.cycle_due FROM service_renewals r JOIN recurring_services s ON s.id=r.service_id JOIN clients c ON c.id=s.client_id WHERE r.receivable_id=?'.($client===null?'':' AND '.self::PORTAL_SCOPE);
        return self::rows($sql,$client===null?[$id]:[$id,$client])[0]??null;
    }
    public static function expenseOrigin(int $id):?array{
        return self::rows('SELECT s.id,s.title,r.cycle_due FROM service_renewals r JOIN recurring_services s ON s.id=r.service_id WHERE r.payable_id=?',[$id])[0]??null;
    }
    public static function reminderQuery(?int $client,string $horizon):array{
        $sql="SELECT s.id rid,s.next_due stamp,s.title label,s.revision version FROM recurring_services s JOIN clients c ON c.id=s.client_id WHERE s.status='active' AND c.status='active' AND s.next_due<=?";
        $args=[$horizon];if($client!==null){$sql.=' AND '.self::PORTAL_SCOPE;$args[]=$client;}
        return [$sql.' ORDER BY s.next_due,s.id',$args];
    }
}
