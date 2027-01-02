<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PDO;

/** All indicators are read from their authoritative modules. Only targets are writable. */
final class StrategicDashboard {
    public const PRESETS=['month'=>'Este mês','last_month'=>'Mês anterior','last30'=>'Últimos 30 dias','year'=>'Este ano','custom'=>'Personalizado'];
    public const GOALS=['leads_goal'=>['label'=>'Novos leads','metric'=>'leads','money'=>false],'proposals_goal'=>['label'=>'Propostas aceitas','metric'=>'accepted','money'=>false],'receipts_goal_cents'=>['label'=>'Recebimentos','metric'=>'received','money'=>true],'projects_goal'=>['label'=>'Projetos concluídos','metric'=>'projects_completed','money'=>false]];
    private static function zone():DateTimeZone{return new DateTimeZone('America/Fortaleza');}
    private static function day(string $value):DateTimeImmutable{
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$value,self::zone());
        if(!$d||$d->format('Y-m-d')!==$value)throw new InvalidArgumentException('Informe datas válidas no período.');
        return $d;
    }
    private static function range(DateTimeImmutable $start,DateTimeImmutable $last):array{
        $end=$last->modify('+1 day');$utc=new DateTimeZone('UTC');
        return ['from'=>$start->format('Y-m-d'),'to'=>$last->format('Y-m-d'),'end'=>$end->format('Y-m-d'),'days'=>(int)$start->diff($end)->days,'utc_from'=>$start->setTimezone($utc)->format('Y-m-d H:i:s'),'utc_end'=>$end->setTimezone($utc)->format('Y-m-d H:i:s')];
    }
    public static function period(string $preset='month',string $from='',string $to='',?string $today=null):array{
        $now=self::day($today??Lead::today());
        switch($preset){
            case 'month':$start=$now->modify('first day of this month');$last=$now;break;
            case 'last_month':$start=$now->modify('first day of last month');$last=$now->modify('last day of last month');break;
            case 'last30':$start=$now->modify('-29 days');$last=$now;break;
            case 'year':$start=self::day($now->format('Y').'-01-01');$last=$now;break;
            case 'custom':$start=self::day($from);$last=self::day($to);break;
            default:throw new InvalidArgumentException('Selecione um período válido.');
        }
        if($start>$last||$last>$now||$start->format('Y-m-d')<'2000-01-01'||$start->diff($last)->days>365)throw new InvalidArgumentException('Selecione um intervalo de até 366 dias, sem datas futuras e a partir de 2000.');
        $r=self::range($start,$last);
        // Preceding interval of equal day count (not necessarily previous calendar month).
        $r['previous']=self::range($start->modify('-'.$r['days'].' days'),$start->modify('-1 day'));
        $monthEnd=$start->modify('last day of this month');$goalEnd=$monthEnd<$now?$monthEnd:$now;
        $r['goal_month']=$start->format('d')==='01'&&$last==$goalEnd&&$start->format('Y-m')===$last->format('Y-m')?$start->format('Y-m-d'):null;
        $r['preset']=$preset;return $r;
    }
    // Explicit date boundaries: UTC timestamps for creation/decisions, calendar dates for payments.
    private const RECEIPTS="SELECT p.paid_date day_key,COALESCE(SUM(p.amount_cents),0) cents FROM finance_payments p JOIN finance_receivables r ON r.id=p.receivable_id WHERE p.reversed_at IS NULL AND r.cancelled=0 AND p.paid_date>=? AND p.paid_date<? GROUP BY p.paid_date ORDER BY p.paid_date";
    private const EXPENSES="SELECT p.paid_date day_key,COALESCE(SUM(p.amount_cents),0) cents FROM finance_expense_payments p JOIN finance_payables r ON r.id=p.payable_id WHERE p.reversed_at IS NULL AND r.cancelled=0 AND p.paid_date>=? AND p.paid_date<? GROUP BY p.paid_date ORDER BY p.paid_date";
    private const LEAD_STATES="SELECT status,COUNT(*) n FROM leads WHERE created_at>=? AND created_at<? GROUP BY status";
    private const LEAD_SOURCES="SELECT source,COUNT(*) n FROM leads WHERE created_at>=? AND created_at<? GROUP BY source ORDER BY n DESC,source";
    private const RESPONSES="SELECT status,COUNT(*) n,COALESCE(SUM(total_cents),0) cents FROM proposals WHERE status IN ('accepted','rejected') AND responded_at>=? AND responded_at<? GROUP BY status";
    private const CREATED_PROPOSALS="SELECT COUNT(*) n FROM proposals WHERE created_at>=? AND created_at<?";
    private const SENT_PROPOSALS="SELECT COUNT(*) n FROM proposals WHERE sent_at>=? AND sent_at<?";
    private const NEW_CLIENTS="SELECT COUNT(*) n FROM clients WHERE created_at>=? AND created_at<?";
    private const ACTIVATED_CONTRACTS="SELECT COUNT(*) n FROM contracts WHERE activated_at>=? AND activated_at<?";
    private const COMPLETED_PROJECTS="SELECT COUNT(*) n FROM work_projects WHERE status='completed' AND closed_at>=? AND closed_at<?";
    // For on-time delivery, compare the local completion *day* to the contractual DATE.
    // Convert UTC completion timestamps using the IANA timezone, not a hard-coded offset.
    private const PROJECT_DEADLINES="SELECT closed_at,due_date FROM work_projects WHERE status='completed' AND closed_at>=? AND closed_at<? AND due_date IS NOT NULL";
    private const OPEN_SUPPORT="SELECT COUNT(*) n FROM support_tickets WHERE created_at>=? AND created_at<?";
    private const RENEWALS="SELECT COUNT(*) n FROM service_renewals WHERE renewed_on>=? AND renewed_on<?";
    private const EXPENSE_GROUPS="SELECT f.category,COALESCE(SUM(p.amount_cents),0) cents FROM finance_expense_payments p JOIN finance_payables r ON r.id=p.payable_id JOIN finance_expense_plans f ON f.id=r.plan_id WHERE p.reversed_at IS NULL AND r.cancelled=0 AND p.paid_date>=? AND p.paid_date<? GROUP BY f.category ORDER BY cents DESC,f.category";
    // Group by stable catalog ID; show today's catalog label, rank by negotiated line value BEFORE proposal discounts.
    private const TOP_CATALOG="SELECT c.id,c.title,COUNT(DISTINCT p.id) proposals,COALESCE(SUM(i.total_cents),0) cents FROM proposals p JOIN proposal_items i ON i.proposal_id=p.id JOIN proposal_catalog_links l ON l.proposal_item_id=i.id JOIN commercial_catalog c ON c.id=l.catalog_id WHERE p.status='accepted' AND p.responded_at>=? AND p.responded_at<? GROUP BY c.id,c.title ORDER BY cents DESC,c.id LIMIT 8";
    private const MARGIN="SELECT COUNT(*) n,COALESCE(SUM(p.total_cents),0) sales,COALESCE(SUM(x.cost_cents),0) cost FROM proposals p JOIN (SELECT i.proposal_id,COUNT(*) n,COUNT(l.proposal_item_id) linked,COALESCE(SUM(COALESCE(l.reference_cost_cents,0)*i.quantity),0) cost_cents FROM proposal_items i LEFT JOIN proposal_catalog_links l ON l.proposal_item_id=i.id GROUP BY i.proposal_id) x ON x.proposal_id=p.id WHERE p.status='accepted' AND p.responded_at>=? AND p.responded_at<? AND x.n=x.linked";
    private const PIPELINE="SELECT COUNT(*) n,COALESCE(SUM(total_cents),0) cents FROM proposals WHERE status='sent' AND valid_until>=?";
    private const DELIVERY_QUEUE="SELECT COUNT(*) n FROM work_deliveries d JOIN work_projects w ON w.id=d.project_id WHERE d.status='review' AND w.status IN ('planned','in_progress','paused')";
    private const REVIEWS="SELECT COUNT(*) n,AVG(rating) average FROM client_testimonials WHERE status IN ('pending','published','hidden') AND consented_at IS NOT NULL AND rating BETWEEN 1 AND 5";
    private const NEXT_EVENTS="SELECT id,title,starts_at FROM agenda_events WHERE status IN ('scheduled','confirmed') AND ends_at>=? AND starts_at<? ORDER BY starts_at,id LIMIT 5";
    private const PROJECT_ALERTS="SELECT id,title,due_date FROM work_projects WHERE status IN ('planned','in_progress','paused') AND due_date<? ORDER BY due_date,id LIMIT 5";
    private const RENEWAL_ALERTS="SELECT s.id,s.title,s.next_due FROM recurring_services s JOIN clients c ON c.id=s.client_id WHERE s.status='active' AND c.status='active' AND s.start_date<=? AND s.next_due<=? ORDER BY s.next_due,s.id LIMIT 5";
    private static function rows(string $sql,array $args=[]):array{$s=Database::pdo()->prepare($sql);$s->execute($args);return $s->fetchAll();}
    private static function row(string $sql,array $args=[]):array{return self::rows($sql,$args)[0]??[];}
    private static function count(string $sql,array $args=[]):int{return (int)(self::row($sql,$args)['n']??0);}
    public static function ratio(int $part,int $total):?float{return $total>0?100.0*$part/$total:null;}
    // Percentage variation: undefined when previous is zero; negative prior is not a meaningful rate.
    public static function variation(int $value,int $previous):?float{return $previous>0?100.0*($value-$previous)/$previous:null;}
    public static function cashSeries(array $period,array $receipts,array $expenses):array{
        $daily=$period['days']<=31;$rows=[];$end=self::day($period['end']);
        for($d=self::day($period['from']);$d<$end;$d=$d->modify('+1 day')){
            $key=$d->format($daily?'Y-m-d':'Y-m');if(!isset($rows[$key]))$rows[$key]=['key'=>$key,'label'=>$d->format($daily?'d/m':'m/Y'),'received'=>0,'paid'=>0];
            $day=$d->format('Y-m-d');$rows[$key]['received']+=(int)($receipts[$day]??0);$rows[$key]['paid']+=(int)($expenses[$day]??0);
        }
        return array_values($rows);
    }
    private static function cashMap(string $query,array $args):array{$out=[];foreach(self::rows($query,$args) as $r)$out[$r['day_key']]=(int)$r['cents'];return $out;}
    public static function results(array $p,bool $details=true):array{
        $utc=[$p['utc_from'],$p['utc_end']];$dates=[$p['from'],$p['end']];
        $in=self::cashMap(self::RECEIPTS,$dates);$out=self::cashMap(self::EXPENSES,$dates);
        $lead=array_fill_keys(array_keys(Lead::STATUSES),0);
        foreach(self::rows(self::LEAD_STATES,$utc) as $r)$lead[$r['status']]=(int)$r['n'];
        $answers=['accepted'=>0,'rejected'=>0];$acceptedValue=0;
        foreach(self::rows(self::RESPONSES,$utc) as $r){$answers[$r['status']]=(int)$r['n'];if($r['status']==='accepted')$acceptedValue=(int)$r['cents'];}
        $completed=self::count(self::COMPLETED_PROJECTS,$utc);
        $summary=['received'=>array_sum($in),'paid'=>array_sum($out),'net'=>array_sum($in)-array_sum($out),'leads'=>array_sum($lead),'won'=>$lead['won'],'lost'=>$lead['lost'],'proposals_created'=>self::count(self::CREATED_PROPOSALS,$utc),'sent'=>self::count(self::SENT_PROPOSALS,$utc),'accepted'=>$answers['accepted'],'rejected'=>$answers['rejected'],'accepted_value'=>$acceptedValue,'clients_new'=>self::count(self::NEW_CLIENTS,$utc),'contracts_activated'=>self::count(self::ACTIVATED_CONTRACTS,$utc),'projects_completed'=>$completed,'tickets_opened'=>self::count(self::OPEN_SUPPORT,$utc),'renewals'=>self::count(self::RENEWALS,$dates)];
        $summary['acceptance']=self::ratio($summary['accepted'],$summary['accepted']+$summary['rejected']);
        $summary['lead_win_rate']=self::ratio($summary['won'],$summary['won']+$summary['lost']);
        $summary['ticket_average']=$summary['accepted']>0?(int)round($acceptedValue/$summary['accepted']):null;
        if(!$details)return $summary;
        $onTime=0;$scheduled=0;
        foreach(self::rows(self::PROJECT_DEADLINES,$utc) as $r){
            $scheduled++;$closed=(new DateTimeImmutable($r['closed_at'],new DateTimeZone('UTC')))->setTimezone(self::zone())->format('Y-m-d');
            if($closed<=$r['due_date'])$onTime++;
        }
        $margin=self::row(self::MARGIN,$utc);
        return $summary+['lead_states'=>$lead,'lead_sources'=>self::rows(self::LEAD_SOURCES,$utc),'cash_series'=>self::cashSeries($p,$in,$out),'expense_categories'=>self::rows(self::EXPENSE_GROUPS,$dates),'top_catalog'=>self::rows(self::TOP_CATALOG,$utc),'margin'=>['n'=>(int)$margin['n'],'sales'=>(int)$margin['sales'],'cost'=>(int)$margin['cost'],'rate'=>self::ratio((int)$margin['sales']-(int)$margin['cost'],(int)$margin['sales'])],'deadline_projects'=>$scheduled,'on_time'=>$onTime,'on_time_rate'=>self::ratio($onTime,$scheduled)];
    }
    public static function snapshot():array{
        $today=Lead::today();$now=new DateTimeImmutable('now',self::zone());$renewalLimit=$now->modify('+30 days')->format('Y-m-d');
        $finance=Finance::stats();$expense=Expense::stats();$leads=Lead::summary();$contracts=Contract::stats();$projects=WorkProject::stats();$support=SupportTicket::stats(null);$recurring=RecurringService::stats();
        $pipe=self::row(self::PIPELINE,[$today]);$reviews=self::row(self::REVIEWS);
        return ['date'=>$today,'receivables'=>$finance,'payables'=>$expense,'overdue_rate'=>self::ratio($finance['overdue'],$finance['outstanding']),'leads'=>$leads,'pipeline'=>['n'=>(int)$pipe['n'],'cents'=>(int)$pipe['cents']],'clients'=>Client::stats(),'contracts'=>$contracts,'projects'=>$projects,'deliveries_review'=>self::count(self::DELIVERY_QUEUE),'support'=>$support,'recurring'=>$recurring,'catalog'=>CommercialCatalog::stats(),'reviews'=>['n'=>(int)$reviews['n'],'average'=>$reviews['average']!==null?(float)$reviews['average']:null,'pending'=>Testimonial::stats()['pending']],'agenda'=>self::rows(self::NEXT_EVENTS,[$now->format('Y-m-d H:i:s'),$now->modify('+7 days')->format('Y-m-d H:i:s')]),'late_projects'=>self::rows(self::PROJECT_ALERTS,[$today]),'renewal_alerts'=>self::rows(self::RENEWAL_ALERTS,[$today,$renewalLimit])];
    }
    public static function goal(string $month):array{
        return self::row('SELECT g.*,u.name updated_name FROM strategic_goals g LEFT JOIN users u ON u.id=g.updated_by WHERE g.month_start=?',[$month])?:['month_start'=>$month,'leads_goal'=>0,'proposals_goal'=>0,'receipts_goal_cents'=>0,'projects_goal'=>0,'revision'=>0,'updated_name'=>null,'updated_at'=>null];
    }
    public static function saveGoal(array $data):void{
        $month=Client::field($data,'month_start',10,true);$d=self::day($month);
        if($d->format('d')!=='01'||$month<'2000-01-01'||$month>substr(Lead::today(),0,7).'-01')throw new InvalidArgumentException('Escolha um mês válido, até o mês atual.');
        $raw=Client::field($data,'revision',10,true);
        if(!preg_match('/^(0|[1-9][0-9]{0,9})$/D',$raw))throw new InvalidArgumentException('Meta desatualizada. Recarregue a página.');$rev=(int)$raw;
        $values=[];
        foreach(self::GOALS as $key=>$config){$v=Client::field($data,$key,18);if($v==='')$v='0';
            if($config['money'])$values[]=Proposal::number($v,100000000000);
            else{if(!preg_match('/^[0-9]{1,7}$/D',$v)||(int)$v>1000000)throw new InvalidArgumentException('As metas de quantidade devem ser números inteiros de 0 a 1.000.000.');$values[]=(int)$v;}
        }
        Database::write(static function(PDO $db)use($month,$rev,$values):void{
            $a=Client::actor('strategy.manage');$existing=self::goal($month);
            if((int)$existing['revision']!==$rev)throw new InvalidArgumentException('Metas atualizadas por outro usuário. Confira a versão atual e tente novamente.');
            if($rev){$s=$db->prepare('UPDATE strategic_goals SET leads_goal=?,proposals_goal=?,receipts_goal_cents=?,projects_goal=?,updated_by=?,revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE month_start=?');$s->execute([...$values,$a['id'],$month]);}
            else{$s=$db->prepare('INSERT INTO strategic_goals(month_start,leads_goal,proposals_goal,receipts_goal_cents,projects_goal,updated_by) VALUES (?,?,?,?,?,?)');$s->execute([$month,...$values,$a['id']]);}
        });
    }
}
