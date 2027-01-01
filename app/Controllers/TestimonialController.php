<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AdminAuth,PortalAuth,Csrf,View};
use App\Models\Testimonial;
final class TestimonialController{
 private function headers(bool $portal=false):void{
  header('Cache-Control: private, no-store, max-age=0');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow, noarchive');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');
  if($portal)header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'");
 }
 private function csrf():void{if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada. Atualize a página.');}}
 private function p(array $d,string $k,int $max=160):string{$v=$d[$k]??'';return is_string($v)&&mb_check_encoding($v,'UTF-8')?mb_substr(trim($v),0,$max):'';}
 private function id(array $d,string $k):int{$v=$d[$k]??'';return is_string($v)&&preg_match('/^[1-9][0-9]{0,17}$/D',$v)?(int)$v:0;}
 private function flash(string $key):array{$v=$_SESSION[$key]??[];unset($_SESSION[$key]);return is_array($v)?$v:[];}
 private function redirect(string $path,string $key,string $message):void{$_SESSION[$key]=['message'=>$message];header('Location: '.base_url($path),true,303);exit;}
 private function portalView(array $a,string $error='',?array $submitted=null):void{
  $review=Testimonial::forClient((int)$a['client_id']);$draft=null;
  if($submitted!==null&&($submitted['revision']??null)===(string)($review['revision']??0)){
   $draft=['public_name'=>$this->p($submitted,'public_name',120),'public_company'=>$this->p($submitted,'public_company',160),'testimonial'=>$this->p($submitted,'testimonial',800),'rating'=>$this->p($submitted,'rating',1)];
  }
  View::render('portal/testimonial',['account'=>$a,'review'=>$review,'draft'=>$draft,'flash'=>$this->flash('testimonial_portal_flash'),'error'=>$error]);
 }
 public function portalForm():void{
  $this->headers(true);$a=PortalAuth::user();
  if(!$a){$_SESSION['testimonial_return_after_login']=true;header('Location: '.base_url('portal/login'),true,303);exit;}
  unset($_SESSION['testimonial_return_after_login']);$this->portalView($a);
 }
 public function save():void{
  $this->headers(true);$a=PortalAuth::requireUser();$this->csrf();
  try{Testimonial::save($_POST);$this->redirect('portal/avaliacao','testimonial_portal_flash','Obrigado pela avaliação! Ela será analisada antes de aparecer no site.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$this->portalView($a,$e->getMessage(),$_POST);}
 }
 public function withdraw():void{
  $this->headers(true);$a=PortalAuth::requireUser();$this->csrf();
  try{Testimonial::withdraw($_POST);$this->redirect('portal/avaliacao','testimonial_portal_flash','Avaliação retirada. Seu depoimento não aparecerá mais no site.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$this->portalView($a,$e->getMessage());}
 }
 public function admin():void{
  $this->headers();AdminAuth::requirePermission('testimonials.manage');
  $q=$this->p($_GET,'q');$status=$this->p($_GET,'status',20);$rating=$this->p($_GET,'rating',2);
  View::render('admin/testimonials',['q'=>$q,'status'=>$status,'rating'=>$rating,'stats'=>Testimonial::stats(),'listing'=>Testimonial::listing($q,$status,$rating,$this->id($_GET,'page')?:1),'flash'=>$this->flash('testimonial_admin_flash')]);
 }
 public function moderate():void{
  $this->headers();AdminAuth::requirePermission('testimonials.manage');$this->csrf();
  try{Testimonial::moderate($this->id($_POST,'id'),$_POST);$_SESSION['testimonial_admin_flash']=['message'=>'Moderação registrada. A seção pública foi atualizada.'];}
  catch(\InvalidArgumentException $e){$_SESSION['testimonial_admin_flash']=['message'=>$e->getMessage(),'error'=>true];}
  $query=http_build_query(['q'=>$this->p($_POST,'q'),'status'=>$this->p($_POST,'filter_status',20),'rating'=>$this->p($_POST,'filter_rating',2),'page'=>$this->id($_POST,'page')?:1]);
  header('Location: '.base_url('admin/avaliacoes?'.$query),true,303);exit;
 }
}
