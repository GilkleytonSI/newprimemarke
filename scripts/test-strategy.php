<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Core\{Database,Permissions};
use App\Models\{StrategicDashboard as S,Lead};
try{
    $db=Database::pdo();
    if((int)$db->query("SELECT COUNT(*) FROM schema_migrations WHERE version='23'")->fetchColumn()!==1)throw new RuntimeException('Importe a migração 23.');
    $p=S::period('month','','','2027-01-02');
    if($p['from']!=='2027-01-01'||$p['to']!=='2027-01-02'||$p['days']!==2||$p['goal_month']!=='2027-01-01'||$p['previous']['from']!=='2026-12-30'||$p['previous']['to']!=='2026-12-31'||$p['utc_from']!=='2027-01-01 03:00:00'||$p['utc_end']!=='2027-01-03 03:00:00')throw new RuntimeException('Limites do período incorretos.');
    $p=S::period('last_month','','','2028-03-15');if($p['days']!==29||$p['goal_month']!=='2028-02-01')throw new RuntimeException('Mês bissexto incorreto.');
    $p=S::period('year','','','2028-12-31');if($p['days']!==366||$p['from']!=='2028-01-01')throw new RuntimeException('Ano bissexto incorreto.');
    $blocked=false;try{S::period('custom','2027-01-01','2027-01-03','2027-01-02');}catch(InvalidArgumentException){$blocked=true;}if(!$blocked)throw new RuntimeException('Data futura aceita.');
    $p=S::period('custom','2027-01-01','2027-02-15','2027-02-15');$series=S::cashSeries($p,['2027-01-01'=>3000,'2027-01-31'=>2500,'2027-02-15'=>600],['2027-02-01'=>400]);
    if(count($series)!==2||$series[0]['received']!==5500||$series[1]['paid']!==400||$series[1]['received']!==600)throw new RuntimeException('Série mensal incorreta.');
    if(S::ratio(0,0)!==null||S::ratio(3,4)!==75.0||S::variation(10,0)!==null||S::variation(12,10)!==20.0)throw new RuntimeException('Indicadores proporcionais incorretos.');
    $p=S::period();$r=S::results($p);S::results($p['previous'],false);S::snapshot();S::goal(substr(Lead::today(),0,7).'-01');
    if($r['net']!==$r['received']-$r['paid']||$r['accepted']<$r['margin']['n']||$r['deadline_projects']<$r['on_time'])throw new RuntimeException('Agregados inconsistentes.');
    if(sum_series($r['cash_series'],'received')!==$r['received']||sum_series($r['cash_series'],'paid')!==$r['paid'])throw new RuntimeException('Série e indicadores divergentes.');
    if(Permissions::allows('editor','strategy.manage')||!Permissions::allows('admin','strategy.manage')||!Permissions::allows('superadmin','strategy.manage'))throw new RuntimeException('Permissões incorretas.');
    echo "OK: consultas, datas, metas, agrupamentos, indicadores e permissões. Nenhum registro foi alterado.\n";
}catch(Throwable $e){fwrite(STDERR,'Verificação falhou: '.($e instanceof PDOException?'SQLSTATE '.$e->getCode().' / MySQL '.($e->errorInfo[1]??'N/A'):$e->getMessage())."\n");exit(1);}
function sum_series(array $series,string $key):int{return array_sum(array_column($series,$key));}
