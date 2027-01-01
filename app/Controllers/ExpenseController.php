<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AdminAuth,Csrf,View};
use App\Models\{Expense,Finance};
final class ExpenseController{
 private function secure():array{header('Cache-Control: private, no-store, max-age=0');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow, noarchive');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');AdminAuth::requirePermission('finance.manage');return AdminAuth::user();}
 private function id(array $d,string $k):int{$v=$d[$k]??'';return is_string($v)&&preg_match('/^[1-9][0-9]{0,17}$/D',$v)?(int)$v:0;}
 private function p(array $d,string $k,int $max=180):string{$v=$d[$k]??'';return is_string($v)&&mb_check_encoding($v,'UTF-8')?mb_substr(trim($v),0,$max):'';}
 private function csrf():void{if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada. Atualize a página.');}}
 private function flash():array{$f=$_SESSION['expense_flash']??[];unset($_SESSION['expense_flash']);return is_array($f)?$f:[];}
 private function redirect(string $path,string $message):void{$_SESSION['expense_flash']=['message'=>$message];header('Location: '.base_url('admin/'.$path),true,303);exit;}
 private function render(string $view,array $a,array $vars=[],string $error=''):void{View::render('expenses/'.$view,['portal'=>false,'account'=>$a,'prefix'=>'admin','flash'=>$this->flash(),'error'=>$error]+$vars);}
 private function missing(array $a):void{http_response_code(404);$this->render('missing',$a);}
 public function overview():void{$a=$this->secure();$this->render('overview',$a,['receivable'=>Finance::stats(),'payable'=>Expense::stats(),'categories'=>Expense::categories()]);}
 public function index():void{
  $a=$this->secure();$f=['q'=>$this->p($_GET,'q'),'status'=>$this->p($_GET,'status'),'category'=>$this->p($_GET,'category'),'plan_id'=>$this->id($_GET,'plan_id'),'from'=>'','to'=>''];$err='';
  try{foreach(['from','to'] as $k)if($this->p($_GET,$k)!=='')$f[$k]=Finance::date($_GET,$k);if($f['from']&&$f['to']&&$f['from']>$f['to'])throw new \InvalidArgumentException('Período de vencimentos inválido.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$f['from']=$f['to']='';$err=$e->getMessage();}
  $this->render('list',$a,['filters'=>$f,'listing'=>Expense::listing($f,$this->id($_GET,'page')?:1),'stats'=>Expense::stats()],$err);
 }
 private function form(array $a,array $v=[],string $err=''):void{$key=$v['request_key']??'';if(!is_string($key)||!preg_match('/^[a-f0-9]{64}$/D',$key))$key=bin2hex(random_bytes(32));$this->render('form',$a,['values'=>$v,'requestKey'=>$key],$err);}
 public function newForm():void{$this->form($this->secure());}
 public function create():void{
  $a=$this->secure();$this->csrf();
  try{if(($_POST['confirm']??null)!=='1')throw new \InvalidArgumentException('Confirme o lançamento da despesa.');$id=Expense::create($_POST);$this->redirect('financeiro/despesa?id='.$id,'Despesa registrada. Confira as parcelas geradas.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$this->form($a,$_POST,$e->getMessage());}
 }
 private function detailView(array $a,int $id,string $err=''):void{
  $r=Expense::find($id);if(!$r){$this->missing($a);return;}
  $this->render('detail',$a,['charge'=>$r,'payments'=>Expense::payments($id,$this->id($_GET,'page')?:1),'history'=>Expense::history((int)$r['plan_id'],$id,$this->id($_GET,'history_page')?:1)],$err);
 }
 public function detail():void{$a=$this->secure();$this->detailView($a,$this->id($_GET,'id'));}
 public function action():void{
  $a=$this->secure();$this->csrf();$id=$this->id($_POST,'id');if(!Expense::find($id)){$this->missing($a);return;}
  try{if(($_POST['confirm']??null)!=='1')throw new \InvalidArgumentException('Confirme a operação financeira.');Expense::action($id,$this->id($_POST,'revision'),$_POST);$this->redirect('financeiro/despesa?id='.$id,'Operação registrada no histórico da despesa.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$this->detailView($a,$id,$e->getMessage());}
 }
}
