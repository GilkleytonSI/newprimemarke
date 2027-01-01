<?php
declare(strict_types=1);
namespace App\Core;

use App\Models\{Proposal,Lead};
require_once dirname(__DIR__).'/Support/fpdf/fpdf.php';

/** A4, server-side, no external assets, no Composer installation.
 * FPDF's built-in Helvetica uses WinAnsi; Portuguese accents are supported.
 */
final class ProposalPdf extends \FPDF {
 private array $proposal;
 public function __construct(array $proposal){
  parent::__construct('P','mm','A4');$this->proposal=$proposal;
  $this->SetMargins(18,22,18);$this->SetAutoPageBreak(true,22);
  $this->AliasNbPages();$this->SetTitle(Proposal::ref((int)$proposal['id']).' - '.$proposal['title'],true);
  $this->SetAuthor($proposal['snapshot']['issuer']['name'],true);
 }
 private static function enc(string $value):string{return mb_convert_encoding($value,'Windows-1252','UTF-8');}
 private function pFont(string $style='',int $size=10):void{$this->SetFont('Helvetica',$style,$size);}
 private function ink():void{$this->SetTextColor(27,42,64);}
 private function muted():void{$this->SetTextColor(85,102,125);}
 private function lineText(string $value,float $height=5.5,float $width=174,string $align='L'):void{
  $this->MultiCell($width,$height,self::enc($value),0,$align);
 }
 private function space(float $height):void{if($this->GetY()+$height>272)$this->AddPage();}
 private function label(string $text):void{
  $this->space(18);$this->Ln(3);$this->pFont('B',10);$this->SetTextColor(37,99,235);$this->lineText($text,6);$this->ink();
 }
 public function Header(){
  $this->SetFillColor(10,23,43);$this->Rect(0,0,210,12,'F');
  $this->SetFillColor(59,130,246);$this->Rect(0,12,210,1.5,'F');
  $this->SetY(4);$this->SetX(18);$this->pFont('B',10);$this->SetTextColor(255,255,255);
  $this->Cell(100,5,self::enc('PROPOSTA COMERCIAL'),0,0,'L');
  $this->Cell(74,5,self::enc(Proposal::ref((int)$this->proposal['id'])),0,0,'R');$this->SetY(22);$this->ink();
 }
 public function Footer(){
  $this->SetY(-17);$this->SetDrawColor(213,223,235);$this->Line(18,$this->GetY(),192,$this->GetY());
  $this->Ln(2);$this->pFont('',9);$this->muted();$this->Cell(115,5,self::enc(Proposal::ref((int)$this->proposal['id']).' | Documento comercial'),0,0,'L');
  $this->Cell(59,5,self::enc('Página '.$this->PageNo().'/{nb}'),0,0,'R');
 }
 public static function render(array $p):string{
  $pdf=new self($p);$pdf->AddPage();
  $client=$p['snapshot']['client'];$issuer=$p['snapshot']['issuer'];
  $pdf->pFont('B',19);$pdf->ink();$pdf->lineText($issuer['name'],9);
  $pdf->pFont('',9);$pdf->muted();
  foreach([$issuer['email'],$issuer['phone'],$issuer['site']] as $v)if($v!=='')$pdf->lineText($v,4.5);
  $pdf->Ln(4);$pdf->pFont('B',16);$pdf->ink();$pdf->lineText($p['title'],7.5);
  $pdf->pFont('B',10);$pdf->SetTextColor(37,99,235);$pdf->lineText(Proposal::STATUSES[$p['effective']].'  |  Validade: '.Lead::date($p['valid_until']),6);
  $pdf->pFont('',9);$pdf->muted();$pdf->lineText('Emissão: '.Lead::dateTime($p['sent_at']??$p['created_at']),5);
  $pdf->label('CLIENTE');
  $pdf->pFont('B',12);$pdf->lineText($client['name'],6);
  $pdf->pFont('',10);foreach([$client['company'],$client['email'],$client['phone']] as $v)if($v!=='')$pdf->lineText($v,5.5);
  $pdf->label('SERVIÇOS E INVESTIMENTO');
  foreach($p['items'] as $i=>$item){
   $pdf->space(26);$pdf->SetFillColor(239,244,251);$pdf->SetDrawColor(213,223,235);$pdf->pFont('B',10);
   $pdf->Cell(174,7,self::enc('ITEM '.($i+1)),0,1,'L',true);
   $pdf->lineText($item['title'],6);
   if($item['description']!==''){$pdf->pFont('',10);$pdf->muted();$pdf->lineText($item['description'],5.2);}
   $pdf->space(12);$pdf->ink();$pdf->pFont('',10);
   $pdf->Cell(88,7,self::enc((string)$item['quantity'].' × '.Proposal::money((int)$item['unit_cents'])),0,0);
   $pdf->pFont('B',10);$pdf->Cell(86,7,self::enc(Proposal::money((int)$item['total_cents'])),0,1,'R');
   $pdf->Ln(2);
  }
  $pdf->space(34);$pdf->Ln(2);$pdf->SetDrawColor(213,223,235);$pdf->Line(18,$pdf->GetY(),192,$pdf->GetY());$pdf->Ln(3);
  foreach(['Subtotal'=>$p['subtotal_cents'],'Desconto'=>$p['discount_cents']] as $label=>$c){
   $pdf->pFont('',10);$pdf->Cell(104,6,self::enc($label),0,0,'R');$pdf->Cell(70,6,self::enc(Proposal::money((int)$c)),0,1,'R');
  }
  $pdf->SetFillColor(10,23,43);$pdf->SetTextColor(255,255,255);$pdf->pFont('B',13);$pdf->Cell(98,12,self::enc('TOTAL DA PROPOSTA'),0,0,'L',true);
  $pdf->Cell(76,12,self::enc(Proposal::money((int)$p['total_cents'])),0,1,'R',true);$pdf->ink();
  $pdf->label('CONDIÇÕES DE PAGAMENTO');$pdf->pFont('',10);$pdf->lineText($p['payment_terms'],5.5);
  if($p['delivery']!==''){$pdf->label('PRAZO DE ENTREGA');$pdf->pFont('',10);$pdf->lineText($p['delivery'],5.5);}
  if($p['terms']!==''){$pdf->label('CONDIÇÕES E OBSERVAÇÕES');$pdf->pFont('',10);$pdf->lineText($p['terms'],5.5);}
  if($p['responded_at']!==null){
   $pdf->label('RESPOSTA REGISTRADA');$pdf->pFont('',10);$pdf->lineText(Proposal::STATUSES[$p['status']].' por '.$p['response_name'].' em '.Lead::dateTime($p['responded_at']),5.5);
   if($p['response_note']!=='')$pdf->lineText($p['response_note'],5.5);
  }
  return $pdf->Output('S');
 }
}
