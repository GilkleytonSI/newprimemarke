<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{AdminAuth,Csrf,View,ProposalPdf};
use App\Models\{Proposal,Lead,SiteSettings,CommercialCatalog};

final class ProposalController {
 private function secure(bool $admin=true):void{
  header('Cache-Control: private, no-store');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow, noarchive');header('X-Content-Type-Options: nosniff');
  if($admin)AdminAuth::requirePermission('proposals.manage');
  else header("Content-Security-Policy: default-src 'none'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
 }
 private function param(array $d,string $k,int $max=4096):string{
  $v=$d[$k]??'';return is_string($v)&&mb_check_encoding($v,'UTF-8')?mb_substr(trim($v),0,$max):'';
 }
 private function id(array $d,string $key):int{$v=$this->param($d,$key);return preg_match('/^[1-9][0-9]{0,17}$/D',$v)?(int)$v:0;}
 private function check():void{if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada. Atualize a página e tente novamente.');}}
 private function flash():array{$f=$_SESSION['pm_flash']??[];unset($_SESSION['pm_flash']);return is_array($f)?$f:[];}
 private function redirect(string $path,string $message):void{$_SESSION['pm_flash']=['type'=>'success','message'=>$message];header('Location: '.base_url($path),true,303);exit;}
 private function missing(bool $admin=true):void{http_response_code(404);View::render($admin?'admin/proposal-missing':'proposal/unavailable');}
 public function index():void{
  $this->secure();$q=$this->param($_GET,'q',180);$status=$this->param($_GET,'status',20);$leadId=$this->id($_GET,'lead_id');
  if(!isset(Proposal::STATUSES[$status]))$status='';
  View::render('admin/proposals',['q'=>$q,'status'=>$status,'leadId'=>$leadId,'listing'=>Proposal::listing($q,$status,$leadId,$this->id($_GET,'page')?:1),'stats'=>Proposal::stats(),'flash'=>$this->flash()]);
 }
 private function defaultValues(array $lead):array{
  return ['title'=>'Proposta comercial'.($lead['service']!==''?' — '.$lead['service']:''),'valid_until'=>(new \DateTimeImmutable(Lead::today()))->modify('+15 days')->format('Y-m-d'),'delivery'=>'','payment_terms'=>'','terms'=>'','discount_type'=>'none','discount_value'=>'0,00','items'=>[['title'=>$lead['service'],'description'=>'','quantity'=>'1','unit'=>'0,00']]];
 }
 private function valuesFor(array $p):array{
  $v=$p;$v['discount_value']=Proposal::decimal((int)$p['discount_value']);
  $v['items']=array_map(static function($item){
   $row=['title'=>$item['title'],'description'=>$item['description'],'quantity'=>(string)$item['quantity'],'unit'=>Proposal::decimal((int)$item['unit_cents'])];
   if(!empty($item['catalog_id']))foreach(['catalog_id','catalog_revision','source_item_id','catalog_title','catalog_kind','billing_unit','reference_price_cents','reference_cost_cents'] as $k)$row[$k]=$item[$k]??'';
   return $row;
  },$p['items']);
  return $v;
 }
 private function submitted(array $input):array{
  $v=[];foreach(['title','valid_until','delivery','payment_terms','terms','discount_type','discount_value'] as $k)$v[$k]=$this->param($input,$k);
  $v['items']=[];$rows=$input['items']??[];if(is_array($rows))foreach(array_slice($rows,0,20) as $r)if(is_array($r)){
   $item=[];foreach(['title','description','quantity','unit','catalog_id','catalog_revision','source_item_id'] as $k)$item[$k]=$this->param($r,$k,600);$v['items'][]=$item;
  }
  if(!$v['items'])$v['items'][]=['title'=>'','description'=>'','quantity'=>'1','unit'=>'0,00'];
  return $v;
 }
 private function render(?array $p,array $lead,array $values,string $error=''):void{
  $share=$_SESSION['proposal_share']??null;
  if(is_array($share)&&$p&&(int)($share['id']??0)===(int)$p['id']){
   unset($_SESSION['proposal_share']);
   $url=base_url('proposta?token='.$share['token']);$public=SiteSettings::get('site_url');
   $configured=$public!==''?rtrim($public,'/').'/proposta?token='.$share['token']:'';
  }else{$url='';$configured='';}
  View::render('admin/proposal-form',['catalogCategories'=>AdminAuth::can('commercial.manage')?CommercialCatalog::categories(true):[],'proposal'=>$p,'lead'=>$lead,'values'=>$values,'history'=>$p?Proposal::timeline((int)$p['id']):[],'shareUrl'=>$url,'configuredUrl'=>$configured,'flash'=>$this->flash(),'error'=>$error]);
 }
 public function detail():void{
  $this->secure();
  if(array_key_exists('id',$_GET)){
   $id=$this->id($_GET,'id');$p=$id?Proposal::find($id,true):null;
   if(!$p){$this->missing();return;}
   $lead=Lead::find((int)$p['lead_id']);if(!$lead){$this->missing();return;}
   $this->render($p,$lead,$this->valuesFor($p));return;
  }
  $leadId=$this->id($_GET,'lead_id');
  if(!$leadId){$q=$this->param($_GET,'q',180);View::render('admin/proposal-select',['q'=>$q,'leads'=>Proposal::leads($q)]);return;}
  $lead=Lead::find($leadId);if(!$lead){$this->missing();return;}
  $this->render(null,$lead,$this->defaultValues($lead));
 }
 public function save():void{
  $this->secure();$this->check();
  $id=$this->id($_POST,'id');
  if(isset($_POST['id'])&&(!is_string($_POST['id'])||($_POST['id']!==''&&!$id))){http_response_code(422);exit('Proposta inválida.');}
  $p=$id?Proposal::find($id,true):null;if($id&&!$p){$this->missing();return;}
  $leadId=$p?(int)$p['lead_id']:$this->id($_POST,'lead_id');$lead=Lead::find($leadId);
  if(!$lead){$this->missing();return;}
  $revision=$this->id($_POST,'revision');
  try{$saved=Proposal::save($id,$leadId,$revision,$_POST);$this->redirect('admin/proposta?id='.$saved,'Proposta salva como rascunho.');}
  catch(\InvalidArgumentException $e){
   http_response_code(422);$fresh=$id?Proposal::find($id,true):null;
   $values=$fresh&&((int)$fresh['revision']!==$revision||$fresh['status']!=='draft')?$this->valuesFor($fresh):$this->submitted($_POST);
   $this->render($fresh,$lead,$values,$e->getMessage());
  }
 }
 private function action(string $action):void{
  $this->secure();$this->check();$id=$this->id($_POST,'id');$p=$id?Proposal::find($id,true):null;
  if(!$p){$this->missing();return;}
  try{
   if(($_POST['confirm']??null)!=='1')throw new \InvalidArgumentException('Confirme a ação antes de continuar.');
   if($action==='cancel'){Proposal::cancel($id,$this->id($_POST,'revision'));$this->redirect('admin/proposta?id='.$id,'Proposta cancelada.');}
   $token=Proposal::release($id,$this->id($_POST,'revision'),$action==='rotate');
   $_SESSION['proposal_share']=['id'=>$id,'token'=>$token];
   $this->redirect('admin/proposta?id='.$id,$action==='rotate'?'Link renovado. O link anterior deixou de funcionar.':'Proposta disponibilizada. Copie o link para enviar ao cliente.');
  }catch(\InvalidArgumentException $e){
   http_response_code(422);$p=Proposal::find($id,true);$lead=Lead::find((int)$p['lead_id']);$this->render($p,$lead,$this->valuesFor($p),$e->getMessage());
  }
 }
 public function release():void{$this->action('release');}
 public function rotate():void{$this->action('rotate');}
 public function cancel():void{$this->action('cancel');}
 public function adminPdf():void{$this->secure();$p=Proposal::find($this->id($_GET,'id'));if(!$p){$this->missing();return;}$this->pdf($p);}
 private function pdf(array $p):void{
  $data=ProposalPdf::render($p);
  header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="'.Proposal::ref((int)$p['id']).'.pdf"');header('Content-Length: '.strlen($data));echo $data;
 }
 public function publicDetail():void{
  $this->secure(false);$token=$this->param($_GET,'token');$p=Proposal::publicFind($token);
  if(!$p){$this->missing(false);return;}
  View::render('proposal/public',['proposal'=>$p,'token'=>$token,'error'=>'']);
 }
 public function publicPdf():void{
  $this->secure(false);$p=Proposal::publicFind($this->param($_GET,'token'));if(!$p){$this->missing(false);return;}$this->pdf($p);
 }
 public function respond():void{
  $this->secure(false);$this->check();$token=$this->param($_POST,'token');$p=Proposal::publicFind($token);
  if(!$p){$this->missing(false);return;}
  try{Proposal::respond($token,$_POST);header('Location: '.base_url('proposta?token='.$token),true,303);exit;}
  catch(\InvalidArgumentException $e){http_response_code(422);$p=Proposal::publicFind($token);if(!$p){$this->missing(false);return;}View::render('proposal/public',['proposal'=>$p,'token'=>$token,'error'=>$e->getMessage()]);}
 }
}
