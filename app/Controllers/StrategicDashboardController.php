<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{AdminAuth,Csrf,View,Database};
use App\Models\{StrategicDashboard as Strategy,Proposal,Lead};
use InvalidArgumentException;

final class StrategicDashboardController {
    private function secure():void{
        AdminAuth::requirePermission('strategy.manage');
        header('Cache-Control: private, no-store');header('X-Robots-Tag: noindex, nofollow');header('X-Content-Type-Options: nosniff');
    }
    private function p(array $a,string $key,string $default=''):string{
        $v=$a[$key]??$default;return is_string($v)?substr(trim($v),0,40):'';
    }
    private function readPeriod():array{return Strategy::period($this->p($_GET,'period','month'),$this->p($_GET,'from'),$this->p($_GET,'to'));}
    private function show(array $period,string $error='',array $input=[]):void{
        // One read transaction for all metrics; no locks on operational records.
        $db=Database::pdo();$db->beginTransaction();
        try{
            $results=Strategy::results($period);$previous=Strategy::results($period['previous'],false);$snapshot=Strategy::snapshot();
            $goal=$period['goal_month']?Strategy::goal($period['goal_month']):null;
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        $flash=$_SESSION['pm_flash']??[];unset($_SESSION['pm_flash']);
        View::render('strategic/dashboard',compact('period','results','previous','snapshot','goal','error','input','flash'));
    }
    public function index():void{
        $this->secure();
        try{$p=$this->readPeriod();}catch(InvalidArgumentException $e){http_response_code(422);$this->show(Strategy::period(),$e->getMessage());return;}
        $this->show($p);
    }
    public function saveGoal():void{
        $this->secure();
        if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada. Atualize a página.');}
        $month=$this->p($_POST,'month_start');
        try{
            if(!preg_match('/^[0-9]{4}-[0-9]{2}-01$/D',$month))throw new InvalidArgumentException('Mês inválido.');
            $end=(new \DateTimeImmutable($month))->modify('last day of this month')->format('Y-m-d');
            $period=Strategy::period('custom',$month,min($end,Lead::today()));
            if($period['goal_month']!==$month)throw new InvalidArgumentException('Mês inválido.');
        }catch(\Exception $e){http_response_code(422);$this->show(Strategy::period(),'Escolha um mês válido.');return;}
        try{
            Strategy::saveGoal($_POST);$_SESSION['pm_flash']=['type'=>'success','message'=>'Metas mensais salvas.'];
            header('Location: '.base_url('admin/dashboard-estrategico?'.http_build_query(['period'=>'custom','from'=>$period['from'],'to'=>$period['to']]).'#metas'),true,303);exit;
        }catch(InvalidArgumentException $e){http_response_code(422);$input=[];if((int)Strategy::goal($month)['revision']===(int)$this->p($_POST,'revision'))foreach(Strategy::GOALS as $key=>$config)$input[$key]=$this->p($_POST,$key);$this->show($period,$e->getMessage(),$input);}
    }
    public function export():void{
        $this->secure();
        try{$p=$this->readPeriod();}catch(InvalidArgumentException $e){http_response_code(422);$this->show(Strategy::period(),$e->getMessage());return;}
        $db=Database::pdo();$db->beginTransaction();
        try{$r=Strategy::results($p);$prev=Strategy::results($p['previous'],false);$db->commit();}
        catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="primemarke-indicadores-'.$p['from'].'-'.$p['to'].'.csv"');
        $f=fopen('php://output','wb');echo "\xEF\xBB\xBF";
        $line=static function(array $row)use($f){fputcsv($f,$row,';','"','');};
        $line(['PrimeMarke - Indicadores estratégicos',$p['from'],$p['to']]);
        $line(['Comparação',$p['previous']['from'],$p['previous']['to']]);$line(['Indicador','Período','Anterior','Unidade']);
        $labels=['leads'=>'Leads novos','proposals_created'=>'Propostas criadas','sent'=>'Propostas enviadas','accepted'=>'Propostas aceitas','rejected'=>'Propostas recusadas','accepted_value'=>'Valor aceito','received'=>'Recebimentos','paid'=>'Pagamentos','net'=>'Resultado de caixa registrado','clients_new'=>'Novos clientes','contracts_activated'=>'Contratos ativados','projects_completed'=>'Projetos concluídos','tickets_opened'=>'Solicitações abertas','renewals'=>'Renovações registradas'];
        foreach($labels as $k=>$label){$money=in_array($k,['accepted_value','received','paid','net'],true);$line([$label,$money?Proposal::decimal($r[$k]):$r[$k],$money?Proposal::decimal($prev[$k]):$prev[$k],$money?'BRL':'Quantidade']);}
        $line(['Taxa de aceitação',$r['acceptance']===null?'':number_format($r['acceptance'],2,',',''),$prev['acceptance']===null?'':number_format($prev['acceptance'],2,',',''),'%']);
        $line([]);$line(['Competência','Recebimentos (BRL)','Pagamentos (BRL)','Resultado (BRL)']);
        foreach($r['cash_series'] as $row)$line([$row['key'],Proposal::decimal($row['received']),Proposal::decimal($row['paid']),Proposal::decimal($row['received']-$row['paid'])]);
        fclose($f);
    }
}
