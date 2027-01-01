<?php
declare(strict_types=1);
namespace App\Core;
use App\Models\{Contract,Proposal,Lead};
require_once dirname(__DIR__).'/Support/fpdf/fpdf.php';
final class ContractPdf extends \FPDF{
 private array $c;
 public function __construct(array $c){parent::__construct('P','mm','A4');$this->c=$c;$this->SetMargins(18,22,18);$this->SetAutoPageBreak(true,22);$this->AliasNbPages();$this->SetTitle(Contract::ref((int)$c['id']).' - '.$c['title'],true);$this->SetAuthor($c['snapshot']['proposal']['issuer']['name'],true);}
 private static function enc(string $s):string{return mb_convert_encoding($s,'Windows-1252','UTF-8');}
 private function para(string $s,string $style='',int $size=10,float $h=5.5):void{$this->SetFont('Helvetica',$style,$size);$this->SetTextColor(27,42,64);$this->MultiCell(174,$h,self::enc($s));}
 private function heading(string $s):void{if($this->GetY()>245)$this->AddPage();$this->Ln(4);$this->SetFillColor(235,242,251);$this->SetTextColor(30,79,145);$this->SetFont('Helvetica','B',10);$this->Cell(174,8,self::enc($s),0,1,'L',true);$this->Ln(2);}
 public function Header(){$this->SetFillColor(10,23,43);$this->Rect(0,0,210,13,'F');$this->SetY(4);$this->SetX(18);$this->SetFont('Helvetica','B',10);$this->SetTextColor(255,255,255);$this->Cell(110,5,self::enc('CONTRATO | REGISTRO INTERNO'),0,0);$this->Cell(64,5,self::enc(Contract::ref((int)$this->c['id'])),0,0,'R');$this->SetY(22);}
 public function Footer(){$this->SetY(-17);$this->SetDrawColor(211,222,235);$this->Line(18,$this->GetY(),192,$this->GetY());$this->Ln(2);$this->SetFont('Helvetica','',8);$this->SetTextColor(85,102,125);$this->Cell(120,5,self::enc('Registro interno - sem assinatura eletrônica'),0,0);$this->Cell(54,5,self::enc('Página '.$this->PageNo().'/{nb}'),0,0,'R');}
 public static function render(array $c):string{
  $pdf=new self($c);$s=$c['snapshot'];$client=$s['client'];$issuer=$s['proposal']['issuer'];$pdf->AddPage();
  $pdf->para($issuer['name'],'B',19,9);$pdf->para($c['title'],'B',16,8);$pdf->para(Contract::STATUSES[$c['effective']].' | Proposta de origem: '.Proposal::ref((int)$c['proposal_id']),'B');
  $pdf->para('Início: '.Lead::date($c['start_date']).' | Término: '.($c['end_date']?Lead::date($c['end_date']):'Indeterminado'));
  $pdf->para('Documento para conferência e controle interno. Não contém assinatura das partes. O aceite comercial não é assinatura deste contrato.','',9,5);
  $pdf->heading('PARTES - DADOS REGISTRADOS');$pdf->para('Prestador: '.$issuer['name'],'B');foreach(['email','phone','site'] as $k)if(!empty($issuer[$k]))$pdf->para($issuer[$k]);
  $pdf->Ln(2);$pdf->para('Cliente: '.$client['name'],'B');foreach(['company','email','phone','document'] as $k)if(!empty($client[$k]))$pdf->para(($k==='document'?'Documento: ':'').$client[$k]);
  $pdf->heading('ESCOPO E VALORES DA PROPOSTA ACEITA');
  foreach($s['items'] as $i){if($pdf->GetY()>244)$pdf->AddPage();$pdf->para($i['title'],'B',11,6);if($i['description']!=='')$pdf->para($i['description']);$pdf->para($i['quantity'].' x '.Proposal::money((int)$i['unit_cents']).' = '.Proposal::money((int)$i['total_cents']));$pdf->Ln(2);}
  $pdf->para('Subtotal: '.Proposal::money((int)$s['subtotal_cents']).' | Desconto: '.Proposal::money((int)$s['discount_cents']));$pdf->para('Valor contratado: '.Proposal::money((int)$s['total_cents']),'B',14,7);
  foreach(['delivery'=>'PRAZO DE ENTREGA','payment_terms'=>'CONDIÇÕES DE PAGAMENTO','terms'=>'CONDIÇÕES DA PROPOSTA'] as $k=>$label){$pdf->heading($label);$pdf->para($s[$k]?:'Não informado.');}
  $pdf->heading('CONDIÇÕES COMPLEMENTARES');$pdf->para($c['terms']?:'Não informadas.');
  $pdf->heading('REGISTRO COMERCIAL');$pdf->para('Destinatário da proposta original: '.$s['proposal']['client']['name'].(!empty($s['proposal']['client']['company'])?' | '.$s['proposal']['client']['company']:''));$pdf->para('Aceite da proposta: '.($s['responded_at']?Lead::dateTime($s['responded_at']):'Sem data').' | '.$s['response_name']);if($c['activated_at'])$pdf->para('Ativação interna: '.Lead::dateTime($c['activated_at']));if($c['closed_at'])$pdf->para('Encerramento interno: '.Lead::dateTime($c['closed_at']));
  return $pdf->Output('S');
 }
}
