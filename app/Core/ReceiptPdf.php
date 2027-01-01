<?php
declare(strict_types=1);
namespace App\Core;
use App\Models\{Finance,Contract,Lead};
require_once dirname(__DIR__).'/Support/fpdf/fpdf.php';
final class ReceiptPdf extends \FPDF{
 private function para(string $s,int $size=11,string $style='',float $h=6):void{$this->SetFont('Helvetica',$style,$size);$this->SetTextColor(26,43,63);$this->MultiCell(174,$h,mb_convert_encoding($s,'Windows-1252','UTF-8'));}
 public static function render(array $p):string{
  $pdf=new self('P','mm','A4');$s=$p['snapshot'];$issuer=$s['issuer'];$client=$s['payer'];$ref=Finance::receiptRef((int)$p['id']);$pdf->SetTitle('Recibo de recebimento '.$ref,true);$pdf->SetAuthor((string)$issuer['name'],true);$pdf->SetMargins(18,22,18);$pdf->SetAutoPageBreak(true,18);$pdf->AddPage();
  $pdf->SetFillColor(12,26,45);$pdf->Rect(0,0,210,15,'F');$pdf->SetY(5);$pdf->SetX(18);$pdf->SetFont('Helvetica','B',11);$pdf->SetTextColor(255,255,255);$pdf->Cell(174,6,'PRIMEMARKE | '.$ref);$pdf->SetY(25);
  $pdf->para($issuer['name'],19,'B',9);$pdf->para('RECIBO DE RECEBIMENTO',16,'B',8);$pdf->para($ref,11,'B');
  if($p['reversed_at']){$pdf->SetFillColor(255,225,226);$pdf->SetTextColor(150,22,42);$pdf->SetFont('Helvetica','B',13);$pdf->Cell(174,12,mb_convert_encoding('ESTORNADO - RECIBO SEM VALIDADE DE QUITAÇÃO','Windows-1252','UTF-8'),0,1,'C',true);$pdf->para('Estorno registrado em '.Lead::dateTime($p['reversed_at']));}
  $pdf->Ln(5);$pdf->SetFillColor(227,240,249);$pdf->SetFont('Helvetica','B',22);$pdf->SetTextColor(25,65,105);$pdf->Cell(174,18,Finance::money((int)$p['amount_cents']),0,1,'C',true);$pdf->Ln(5);
  $pdf->para('Recebedor: '.$issuer['name'],11,'B');foreach(['email','phone','site'] as $k)if(!empty($issuer[$k]))$pdf->para($issuer[$k],10);
  $pdf->Ln(3);$pdf->para('Pagador / cliente: '.$client['name'],11,'B');if(!empty($client['company']))$pdf->para($client['company']);if(!empty($client['document']))$pdf->para('Documento: '.$client['document']);
  $pdf->Ln(3);$pdf->para('Contrato: '.Contract::ref((int)$s['contract_id']).' - '.$s['contract_title'],11,'B');$pdf->para('Cobrança: '.Finance::ref((int)$p['receivable_id']).' | Parcela '.$s['sequence_no']);$pdf->para($s['description']);$pdf->para('Vencimento registrado: '.Lead::date($s['due_date']));$pdf->para('Data do recebimento informado: '.Lead::date($p['paid_date']));$pdf->para('Meio: '.Finance::METHODS[$p['method']]);
  $pdf->Ln(4);$pdf->para('Valor da cobrança: '.Finance::money((int)$s['charge_cents']));$pdf->para('Saldo da cobrança após este lançamento, na data do registro: '.Finance::money((int)$s['balance_after']),11,'B');$pdf->Ln(4);
  $pdf->para($p['reversed_at']?'Lançamento posteriormente estornado. Consulte o saldo atual no Portal do Cliente.':'Recebimento registrado manualmente pela equipe; refere-se somente ao valor acima e ao lançamento identificado.',10);
  $pdf->para('Documento de controle de recebimento. Não é nota fiscal, comprovante bancário ou confirmação de transferência emitida pelo banco.',9);
  return $pdf->Output('S');
 }
}
