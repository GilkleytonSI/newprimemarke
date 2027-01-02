<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Core\{Database,Permissions,ManagementReportPdf};
use App\Models\{ManagementReport as R,Lead,StrategicDashboard};
try{
 $db=Database::pdo();if((int)$db->query("SELECT COUNT(*) FROM schema_migrations WHERE version='24'")->fetchColumn()!==1)throw new RuntimeException('Importe a migração 24.');
 $defs=R::definitions();if(count($defs)!==18)throw new RuntimeException('Catálogo incompleto.');
 foreach($defs as $key=>$d){
  $f=R::filters($d,[]);$r=R::run($d,$f);R::context($d,$f);
  if($r['total']<count($r['items'])||$r['page']<1||$r['pages']<1)throw new RuntimeException('Paginação incorreta: '.$key);
  foreach($r['items'] as $row)foreach($d['columns'] as $col)R::csvCell($row[$col['key']]??null,$col,$d);
 }
 // Check actual cash totals against Block 23 with the identical interval.
 $f=R::filters($defs['cashflow'],[]);$cash=R::run($defs['cashflow'],$f);$p=StrategicDashboard::period('custom',$f['from'],$f['to']);$s=StrategicDashboard::results($p,false);
 if((int)$cash['metrics'][0]['value']!==$s['received']||(int)$cash['metrics'][1]['value']!==$s['paid']||(int)$cash['metrics'][2]['value']!==$s['net'])throw new RuntimeException('Fluxo de caixa diverge do Dashboard Estratégico.');
 $blocked=false;try{R::filters($defs['cashflow'],['from'=>'2027-02-30','to'=>'2027-03-01']);}catch(InvalidArgumentException){$blocked=true;}if(!$blocked)throw new RuntimeException('Data inválida aceita.');
 $blocked=false;try{R::filters($defs['receivables'],['client_id'=>'1 OR 1=1']);}catch(InvalidArgumentException){$blocked=true;}if(!$blocked)throw new RuntimeException('Identificador inválido aceito.');
 if(R::csvCell('=1+1',['type'=>'text'],[])!=="'=1+1"||R::csvCell(-100,['type'=>'money'],[])!=='-1,00')throw new RuntimeException('Proteção CSV ou formato monetário incorreto.');
 // Synthetic PDF, in memory only; tests row wrapping and headers across several pages.
 $d=$defs['receivables'];$sample=[];for($i=1;$i<=65;$i++)$sample[]=['id'=>$i,'party'=>'Cliente de exemplo — teste','title'=>str_repeat('Descrição longa de cobrança com acentuação. ',3),'date_key'=>'2027-01-02','state'=>'overdue','amount'=>10000,'settled'=>2000,'balance'=>8000];
 $pdf=ManagementReportPdf::render($d,['items'=>$sample,'total'=>count($sample),'metrics'=>[],'extra'=>''],'Vencimento: todas as datas','PrimeMarke','02/01/2027 12:00');
 if(!str_starts_with($pdf,'%PDF-')||preg_match_all('/\/Type \/Page\b/',$pdf)<2)throw new RuntimeException('PDF ou paginação inválidos.');
 if(Permissions::allows('editor','reports.manage')||!Permissions::allows('admin','reports.manage')||!Permissions::allows('superadmin','reports.manage'))throw new RuntimeException('Permissões incorretas.');
 echo "OK: relatórios, filtros, agregados, CSV, PDF multipágina e permissões. Nenhum registro foi alterado.\n";
}catch(Throwable $e){fwrite(STDERR,'Verificação falhou: '.($e instanceof PDOException?'SQLSTATE '.$e->getCode().' / MySQL '.($e->errorInfo[1]??'N/A'):$e->getMessage())."\n");exit(1);}
