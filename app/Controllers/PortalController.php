<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{PortalAuth,Csrf,View,DeliveryFile};
use App\Models\{PortalAccount,PortalProject};
final class PortalController{
 private function privateHeaders():void{
  header('Cache-Control: private, no-store, max-age=0');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow, noarchive');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');
  header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'");
 }
 private function secure():array{$this->privateHeaders();return PortalAuth::requireUser();}
 private function p(array $d,string $key,int $max=4096):string{$v=$d[$key]??'';return is_string($v)&&mb_check_encoding($v,'UTF-8')&&strlen($v)<=$max?$v:'';}
 private function id(array $d,string $k):int{$v=$this->p($d,$k,40);return preg_match('/^[1-9][0-9]{0,17}$/D',$v)?(int)$v:0;}
 private function csrf():void{if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada. Atualize a página.');}}
 private function flash():array{$f=$_SESSION['portal_flash']??[];unset($_SESSION['portal_flash']);return is_array($f)?$f:[];}
 private function redirect(string $path,string $message=''):void{if($message!=='')$_SESSION['portal_flash']=['type'=>'success','message'=>$message];header('Location: '.base_url($path),true,303);exit;}
 private function missing(?array $account=null):void{http_response_code(404);View::render('portal/missing',['account'=>$account]);}
 private function loginDestination():string{$review=($_SESSION['testimonial_return_after_login']??false)===true;unset($_SESSION['testimonial_return_after_login']);return $review?'portal/avaliacao':'portal';}
 public function loginForm():void{
  $this->privateHeaders();if(PortalAuth::user())$this->redirect($this->loginDestination());View::render('portal/login',['error'=>'','flash'=>$this->flash()]);
 }
 public function login():void{
  $this->privateHeaders();$this->csrf();if(PortalAuth::login($this->p($_POST,'email',254),$this->p($_POST,'password',72)))$this->redirect($this->loginDestination());
  http_response_code(422);View::render('portal/login',['error'=>'E-mail ou senha inválidos, acesso não ativado ou limite de tentativas atingido. Tente novamente mais tarde.','flash'=>[]]);
 }
 public function activationForm():void{
  $this->privateHeaders();$token=$this->p($_GET,'token',64);
  if(!PortalAccount::inviteValid($token)){http_response_code(404);View::render('portal/activate',['token'=>'','error'=>'Convite inválido ou expirado. Solicite um novo link à PrimeMarke.']);return;}
  View::render('portal/activate',['token'=>$token,'error'=>'']);
 }
 public function activate():void{
  $this->privateHeaders();$this->csrf();$token=$this->p($_POST,'token',64);
  try{PortalAccount::activate($token,$_POST);PortalAuth::logout();$this->redirect('portal/login','Senha definida! Entre com seu e-mail e sua nova senha.');}
  catch(\InvalidArgumentException $e){http_response_code(422);View::render('portal/activate',['token'=>PortalAccount::inviteValid($token)?$token:'','error'=>$e->getMessage()]);}
 }
 public function logout():void{$this->privateHeaders();$this->csrf();unset($_SESSION['testimonial_return_after_login']);PortalAuth::logout();$this->redirect('portal/login');}
 public function index():void{
  $a=$this->secure();View::render('portal/index',['account'=>$a,'listing'=>PortalProject::listing((int)$a['client_id'],$this->id($_GET,'page')?:1),'flash'=>$this->flash()]);
 }
 public function project():void{
  $a=$this->secure();$data=PortalProject::detail($this->id($_GET,'id'),(int)$a['client_id']);if(!$data){$this->missing($a);return;}
  View::render('portal/project',['account'=>$a,'portalData'=>$data,'flash'=>$this->flash(),'error'=>'']);
 }
 public function review():void{
  $a=$this->secure();$this->csrf();$pid=$this->id($_POST,'project_id');$vid=$this->id($_POST,'version_id');$data=PortalProject::detail($pid,(int)$a['client_id']);$v=PortalProject::download($vid,(int)$a['client_id']);if(!$data||!$v||(int)$v['project_id']!==$pid){$this->missing($a);return;}
  try{if(($_POST['confirm']??null)!=='1')throw new \InvalidArgumentException('Confirme sua decisão.');PortalProject::decide($pid,$vid,$this->id($_POST,'revision'),$this->p($_POST,'status',20),$_POST);$this->redirect('portal/projeto?id='.$pid.'#entregas','Decisão registrada. A equipe poderá acompanhar sua resposta pelo painel.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$data=PortalProject::detail($pid,(int)$a['client_id']);if(!$data){$this->missing($a);return;}View::render('portal/project',['account'=>$a,'portalData'=>$data,'flash'=>[],'error'=>$e->getMessage()]);}
 }
 public function download():void{
  $a=$this->secure();$v=PortalProject::download($this->id($_GET,'id'),(int)$a['client_id']);if(!$v){$this->missing($a);return;}$path=DeliveryFile::path($v['storage_name']);
  $hash=is_file($path)&&is_readable($path)?@hash_file('sha256',$path):false;
  if(!is_string($hash)||@filesize($path)!==(int)$v['size_bytes']||!hash_equals($v['sha256'],$hash)){http_response_code(404);View::render('portal/missing',['account'=>$a]);return;}
  header('Content-Type: application/octet-stream');header('Content-Disposition: attachment; filename="entrega-'.(int)$v['id'].'.'.strtolower(pathinfo($v['original_name'],PATHINFO_EXTENSION)).'"; filename*=UTF-8\'\''.rawurlencode($v['original_name']));header('Content-Length: '.(int)$v['size_bytes']);readfile($path);
 }
 public function profile():void{$a=$this->secure();View::render('portal/profile',['account'=>$a,'error'=>'']);}
 public function password():void{
  $a=$this->secure();$this->csrf();try{PortalAccount::changePassword($_POST);PortalAuth::logout();$this->redirect('portal/login','Senha alterada. Entre novamente.');}
  catch(\InvalidArgumentException $e){http_response_code(422);View::render('portal/profile',['account'=>$a,'error'=>$e->getMessage()]);}
 }
}
