<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AdminAuth,Database,View,ManagementReportPdf};
use App\Models\{ManagementReport as Report,SiteSettings};
use InvalidArgumentException;

final class ManagementReportController {
 private function secure():void{
  AdminAuth::requirePermission('reports.manage');
  header('Cache-Control: private, no-store');header('X-Robots-Tag: noindex, nofollow');header('X-Content-Type-Options: nosniff');
 }
 private function definitions():array{return array_filter(Report::definitions(),static fn($d)=>AdminAuth::can($d['permission']));}
 private function key():string{
  $v=$_GET['report']??'';return is_string($v)&&strlen($v)<=30?$v:'';
 }
 private function show(array $defs,?array $d=null,array $filters=[],?array $result=null,string $context='',string $error=''):void{
  $clients=$d&&$d['client']?Report::clients():[];View::render('reports/index',compact('defs','d','filters','result','clients','context','error'));
 }
 private function load(array $d,array $f,int $page,?string $format):array{
  $db=Database::pdo();$db->beginTransaction();
  try{$result=Report::run($d,$f,$page,$format);$context=Report::context($d,$f);$db->commit();return [$result,$context];}
  catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 }
 public function index():void{
  $this->secure();$defs=$this->definitions();$key=$this->key();
  if($key===''){$this->show($defs);return;}
  if(!isset($defs[$key])){http_response_code(404);$this->show($defs,null,[],null,'','Relatório indisponível.');return;}
  $d=$defs[$key];$f=Report::defaults($d);
  try{$f=Report::filters($d,$_GET);$page=$_GET['page']??'1';$page=is_string($page)&&preg_match('/^[0-9]{1,8}$/D',$page)?(int)$page:1;[$result,$context]=$this->load($d,$f,$page,null);$this->show($defs,$d,$f,$result,$context);}
  catch(InvalidArgumentException $e){http_response_code(422);$this->show($defs,$d,$f,null,'',$e->getMessage());}
 }
 public function export():void{
  $this->secure();$defs=$this->definitions();$key=$this->key();$format=$_GET['format']??'';
  if(!isset($defs[$key])||!in_array($format,['pdf','csv'],true)){http_response_code(404);$this->show($defs,null,[],null,'','Exportação indisponível.');return;}
  $d=$defs[$key];$f=Report::defaults($d);
  try{$f=Report::filters($d,$_GET);[$result,$context]=$this->load($d,$f,1,$format);}
  catch(InvalidArgumentException $e){http_response_code(422);$this->show($defs,$d,$f,null,'',$e->getMessage());return;}
  $now=new \DateTimeImmutable('now',new \DateTimeZone('America/Fortaleza'));$name='primemarke-'.$key.'-'.$now->format('Y-m-d');
  if($format==='pdf'){
   $brand=SiteSettings::get('brand_name')?:'PrimeMarke';$pdf=ManagementReportPdf::render($d,$result,$context,$brand,$now->format('d/m/Y H:i'));
   header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="'.$name.'.pdf"');header('Content-Length: '.strlen($pdf));echo $pdf;return;
  }
  header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="'.$name.'.csv"');
  $out=fopen('php://output','wb');echo "\xEF\xBB\xBF";fputcsv($out,array_column($d['columns'],'label'),';','"','');
  foreach($result['items'] as $row){$line=[];foreach($d['columns'] as $col)$line[]=Report::csvCell($row[$col['key']]??null,$col,$d);fputcsv($out,$line,';','"','');}
  fclose($out);
 }
}
