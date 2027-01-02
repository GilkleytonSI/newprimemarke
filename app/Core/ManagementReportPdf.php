<?php
declare(strict_types=1);
namespace App\Core;
use App\Models\ManagementReport as Report;
require_once dirname(__DIR__).'/Support/fpdf/fpdf.php';

/** Generates landscape A4 tables with wrapped cells, repeated headings and page numbers. */
final class ManagementReportPdf extends \FPDF {
 private array $def,$widths;
 private string $brand,$emitted;
 private const LEFT=12;
 private const WIDTH=273;
 private const BOTTOM=194;
 public function __construct(array $d,string $brand,string $emitted){
  parent::__construct('L','mm','A4');$this->def=$d;$this->brand=$brand;$this->emitted=$emitted;
  $this->SetMargins(self::LEFT,24,self::LEFT);$this->SetAutoPageBreak(false);$this->AliasNbPages();
  $this->SetTitle($d['name'],true);$this->SetAuthor($brand,true);
  $sum=array_sum(array_column($d['columns'],'width'));$this->widths=[];$x=0;
  foreach($d['columns'] as $i=>$col){$w=$i===count($d['columns'])-1?self::WIDTH-$x:round(self::WIDTH*$col['width']/$sum,2);$this->widths[]=$w;$x+=$w;}
 }
 private static function enc(string $v):string{return mb_convert_encoding(preg_replace('/[\x00-\x1F\x7F]+/u',' ',$v)??'','Windows-1252','UTF-8');}
 private function f(string $style='',int $size=9):void{$this->SetFont('Helvetica',$style,$size);}
 // Wrap already encoded WinAnsi text using actual font widths, including long unbroken words.
 private function wrap(string $s,float $width):array{
  $s=trim($s);if($s==='')return [''];$lines=[];$line='';$max=$width-4;
  foreach(preg_split('/ +/',$s) as $word){
   if($line!==''&&$this->GetStringWidth($line.' '.$word)<=$max){$line.=' '.$word;continue;}
   if($line!==''){$lines[]=$line;$line='';}
   while($this->GetStringWidth($word)>$max){
    $part='';for($i=0,$n=strlen($word);$i<$n;$i++){if($this->GetStringWidth($part.$word[$i])>$max&&$part!=='')break;$part.=$word[$i];}
    if($part==='')$part=$word[0];$lines[]=$part;$word=substr($word,strlen($part));
   }
   $line=$word;
  }
  if($line!==''||!$lines)$lines[]=$line;return $lines;
 }
 private function fit(string $s,float $width):string{
  $s=self::enc($s);if($this->GetStringWidth($s)<=$width-4)return $s;
  while(strlen($s)>0&&$this->GetStringWidth($s.'...')>$width-4)$s=substr($s,0,-1);return $s.'...';
 }
 public function Header(){
  $this->SetFillColor(15,28,48);$this->Rect(0,0,297,16,'F');$this->SetFillColor(59,130,246);$this->Rect(0,16,297,1.2,'F');
  $this->SetXY(self::LEFT,4);$this->f('B',11);$this->SetTextColor(255,255,255);$this->Cell(110,7,$this->fit($this->brand,110),0,0,'L');$this->f('',10);$this->Cell(163,7,$this->fit($this->def['name'].' | Relatório gerencial',163),0,1,'R');
  $this->SetY(24);$this->SetTextColor(29,44,66);
 }
 public function Footer(){
  $this->SetY(-13);$this->SetDrawColor(204,216,230);$this->Line(self::LEFT,$this->GetY(),285,$this->GetY());$this->Ln(2);$this->f('',8);$this->SetTextColor(87,103,125);$this->Cell(190,5,self::enc('Uso interno | Emitido em '.$this->emitted.' (horário de Fortaleza)'),0,0);$this->Cell(83,5,self::enc('Página '.$this->PageNo().'/{nb}'),0,0,'R');
 }
 private function reportText(string $s,int $size=9,string $style='',float $height=4.7):void{
  $this->f($style,$size);$this->SetX(self::LEFT);
  foreach($this->wrap(self::enc($s),self::WIDTH) as $line){$this->Cell(self::WIDTH,$height,$line,0,1,'L');$this->SetX(self::LEFT);}
 }
 private function tableHeader():void{
  $this->f('B',8);$this->SetFillColor(33,53,80);$this->SetTextColor(255,255,255);
  $labels=[];$max=1;foreach($this->def['columns'] as $i=>$col){$lines=$this->wrap(self::enc($col['label']),$this->widths[$i]);$labels[]=$lines;$max=max($max,count($lines));}
  $h=$max*4+4;$y=$this->GetY();$x=self::LEFT;
  foreach($labels as $i=>$lines){$w=$this->widths[$i];$this->Rect($x,$y,$w,$h,'F');foreach($lines as $n=>$label){$this->SetXY($x+1,$y+2+$n*4);$this->Cell($w-2,4,$label,0,0,'L');}$x+=$w;}
  $this->SetXY(self::LEFT,$y+$h);$this->SetTextColor(29,44,66);
 }
 private function tableRow(array $row,int $index):void{
  $this->f('',8);$lines=[];$max=1;
  foreach($this->def['columns'] as $i=>$col){$v=Report::value($row[$col['key']]??null,$col['type'],$this->def);$l=$this->wrap(self::enc($v),$this->widths[$i]);$lines[]=$l;$max=max($max,count($l));}
  $h=$max*4.2+3.4;
  if($this->GetY()+$h>self::BOTTOM){$this->AddPage();$this->tableHeader();$this->f('',8);}
  $y=$this->GetY();$x=self::LEFT;$this->SetDrawColor(218,226,237);
  $this->SetTextColor(29,44,66);$this->SetFillColor(...($index%2?[239,244,250]:[255,255,255]));
  foreach($lines as $i=>$list){$w=$this->widths[$i];$this->Rect($x,$y,$w,$h,'DF');$align=in_array($this->def['columns'][$i]['type'],['number','money','percent','decimal'],true)?'R':'L';
   foreach($list as $n=>$line){$this->SetXY($x+1,$y+1.7+$n*4.2);$this->Cell($w-2,4.2,$line,0,0,$align);}$x+=$w;}
  $this->SetXY(self::LEFT,$y+$h);
 }
 public static function render(array $d,array $result,string $context,string $brand,string $emitted):string{
  $pdf=new self($d,$brand,$emitted);$pdf->AddPage();
  $pdf->reportText($d['name'],18,'B',8);
  $pdf->SetTextColor(87,103,125);$pdf->reportText($d['description']);$pdf->reportText($context,9,'B');if($result['extra']!=='')$pdf->reportText($result['extra']);
  $pdf->reportText('Registros: '.Report::value($result['total'],'number',$d));$pdf->Ln(2);
  $summary=[];foreach($result['metrics'] as $metric)$summary[]=$metric['label'].': '.Report::value($metric['value'],$metric['type'],$d);
  if($summary){$pdf->SetTextColor(37,79,144);$pdf->reportText(implode('  |  ',$summary),10,'B',5);$pdf->Ln(3);}
  $pdf->SetTextColor(29,44,66);
  if(!$result['items']){$pdf->reportText('Nenhum registro encontrado para estes filtros.',11,'B',6);return $pdf->Output('S');}
  if($pdf->GetY()>160)$pdf->AddPage();$pdf->tableHeader();foreach($result['items'] as $i=>$row)$pdf->tableRow($row,$i);
  return $pdf->Output('S');
 }
}
