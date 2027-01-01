<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AdminAuth,PortalAuth,Csrf,View,ReceiptPdf};
use App\Models\{Finance,Contract,Lead};
final class FinanceController{
 public function __construct(private bool $portal){}
 private function secure():array{
  header('Cache-Control: private, no-store, max-age=0');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow, noarchive');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');
  if($this->portal){header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'");return PortalAuth::requireUser();}
  AdminAuth::requirePermission('finance.manage');return AdminAuth::user();
 }
 private function prefix():string{return $this->portal?'portal':'admin';}
 private function cid(array $a):?int{return $this->portal?(int)$a['client_id']:null;}
 private function p(array $d,string $k,int $max=180):string{$v=$d[$k]??'';return is_string($v)&&mb_check_encoding($v,'UTF-8')?mb_substr(trim($v),0,$max):'';}
 private function id(array $d,string $k):int{$v=$d[$k]??'';return is_string($v)&&preg_match('/^[1-9][0-9]{0,17}$/D',$v)?(int)$v:0;}
 private function csrf():void{if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada. Atualize a página.');}}
 private function flash():array{$f=$_SESSION['finance_flash']??[];unset($_SESSION['finance_flash']);return is_array($f)?$f:[];}
 private function redirect(string $path,string $message):void{$_SESSION['finance_flash']=['message'=>$message];header('Location: '.base_url('admin/'.$path),true,303);exit;}
 private function render(string $view,array $a,array $vars=[],string $error=''):void{View::render('finance/'.$view,['portal'=>$this->portal,'account'=>$a,'prefix'=>$this->prefix(),'flash'=>$this->flash(),'error'=>$error]+$vars);}
 private function missing(array $a):void{http_response_code(404);$this->render('missing',$a);}
 public function index():void{
  $a=$this->secure();$f=['q'=>$this->p($_GET,'q'),'status'=>$this->p($_GET,'status'),'kind'=>$this->p($_GET,'kind'),'client_id'=>$this->portal?0:$this->id($_GET,'client_id'),'contract_id'=>$this->id($_GET,'contract_id'),'from'=>'','to'=>''];$err='';
  try{foreach(['from','to'] as $k)if($this->p($_GET,$k)!=='')$f[$k]=Finance::date($_GET,$k);if($f['from']&&$f['to']&&$f['from']>$f['to'])throw new \InvalidArgumentException('Período de vencimentos inválido.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$f['from']=$f['to']='';$err=$e->getMessage();}
  $cid=$this->cid($a);$this->render('list',$a,['filters'=>$f,'listing'=>Finance::listing($cid,$f,$this->id($_GET,'page')?:1),'stats'=>Finance::stats($cid)],$err);
 }
 public function plans():void{$a=$this->secure();$id=$this->id($_GET,'contract_id');$this->planView($a,$id);}
 private function planView(array $a,int $id,string $err=''):void{
  $c=$id?Contract::find($id):null;if($id&&!$c){$this->missing($a);return;}$q=$this->p($_GET,'q');
  $plans=$c?Finance::plans($id):[];$history=[];foreach($plans as $p)$history[$p['id']]=Finance::history((int)$p['id'],null,$this->id($_GET,'history_page')?:1);
  $this->render('plans',$a,['contract'=>$c,'contracts'=>$c?null:Finance::contractOptions($q,$this->id($_GET,'page')?:1),'q'=>$q,'plans'=>$plans,'history'=>$history],$err);
 }
 public function createPlan():void{
  $a=$this->secure();$this->csrf();$id=$this->id($_POST,'contract_id');if(!Contract::find($id)){$this->missing($a);return;}
  try{if(($_POST['confirm']??null)!=='1')throw new \InvalidArgumentException('Confirme o plano de cobrança.');Finance::createPlan($id,$this->id($_POST,'revision'),$_POST);$this->redirect('financeiro/planos?contract_id='.$id,'Plano financeiro criado. Confira as cobranças geradas.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$this->planView($a,$id,$e->getMessage());}
 }
 public function planAction():void{
  $a=$this->secure();$this->csrf();$id=$this->id($_POST,'contract_id');if(!Contract::find($id)){$this->missing($a);return;}
  try{if(($_POST['confirm']??null)!=='1')throw new \InvalidArgumentException('Confirme a operação.');Finance::planAction($id,$this->id($_POST,'plan_id'),$this->id($_POST,'revision'),$_POST);$this->redirect('financeiro/planos?contract_id='.$id,'Plano financeiro atualizado.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$this->planView($a,$id,$e->getMessage());}
 }
 private function detailView(array $a,int $id,string $err=''):void{
  $cid=$this->cid($a);$r=Finance::find($id,$cid);if(!$r){$this->missing($a);return;}
  $this->render('detail',$a,['charge'=>$r,'payments'=>Finance::payments($id,$cid,$this->id($_GET,'page')?:1),'history'=>$this->portal?null:Finance::history((int)$r['plan_id'],$id,$this->id($_GET,'history_page')?:1)],$err);
 }
 public function detail():void{$a=$this->secure();$this->detailView($a,$this->id($_GET,'id'));}
 public function action():void{
  $a=$this->secure();$this->csrf();$id=$this->id($_POST,'id');if(!Finance::find($id)){$this->missing($a);return;}
  try{if(($_POST['confirm']??null)!=='1')throw new \InvalidArgumentException('Confirme a operação financeira.');Finance::receivableAction($id,$this->id($_POST,'revision'),$_POST);$this->redirect('financeiro/cobranca?id='.$id,'Operação registrada no histórico financeiro.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$this->detailView($a,$id,$e->getMessage());}
 }
 public function receipt():void{
  $a=$this->secure();$p=Finance::receipt($this->id($_GET,'id'),$this->cid($a));if(!$p){$this->missing($a);return;}$pdf=ReceiptPdf::render($p);header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="'.Finance::receiptRef((int)$p['id']).($p['reversed_at']?'-estornado':'').'.pdf"');header('Content-Length: '.strlen($pdf));echo $pdf;
 }
}
