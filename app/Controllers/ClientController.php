<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AdminAuth,Csrf,View,Database};
use App\Models\{Client,Contract,Lead};
final class ClientController{
 private function secure():void{header('Cache-Control: private, no-store');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow');AdminAuth::requirePermission('clients.manage');}
 private function p(array $d,string $key,int $max=180):string{$v=$d[$key]??'';return is_string($v)&&mb_check_encoding($v,'UTF-8')?mb_substr(trim($v),0,$max):'';}
 private function id(array $d,string $k):int{$v=$this->p($d,$k,40);return preg_match('/^[1-9][0-9]{0,17}$/D',$v)?(int)$v:0;}
 private function csrf():void{if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada. Atualize a página.');}}
 private function flash():array{$f=$_SESSION['pm_flash']??[];unset($_SESSION['pm_flash']);return is_array($f)?$f:[];}
 private function redirect(string $path,string $text):void{$_SESSION['pm_flash']=['type'=>'success','message'=>$text];header('Location: '.base_url($path),true,303);exit;}
 private function missing():void{http_response_code(404);View::render('admin/crm-missing',['module'=>'clients']);}
 public function index():void{
  $this->secure();$q=$this->p($_GET,'q');$status=$this->p($_GET,'status');if(!isset(Client::STATUSES[$status]))$status='';
  View::render('admin/clients',['q'=>$q,'status'=>$status,'listing'=>Client::listing($q,$status,$this->id($_GET,'page')?:1),'stats'=>Client::stats(),'flash'=>$this->flash()]);
 }
 private function render(?array $c,?array $lead,array $v,string $error=''):void{
  $id=(int)($c['id']??0);$q=$this->p($_GET,'q');$suggestions=$lead?Client::matches($lead):[];$linked=$id?Client::leads($id):[];
  $proposals=[];if($id){$s=Database::pdo()->prepare("SELECT p.id,p.title,p.total_cents,t.id AS contract_id FROM proposals p JOIN client_leads cl ON cl.lead_id=p.lead_id LEFT JOIN contracts t ON t.proposal_id=p.id WHERE cl.client_id=? AND p.status='accepted' ORDER BY p.id DESC");$s->execute([$id]);$proposals=$s->fetchAll();}
  View::render('admin/client-form',['client'=>$c,'lead'=>$lead,'values'=>$v,'error'=>$error,'flash'=>$this->flash(),'q'=>$q,'suggestions'=>$suggestions,'choices'=>$lead?Client::listing($q,'active',$this->id($_GET,'page')?:1):null,'linked'=>$linked,'proposals'=>$proposals,'history'=>$id?Client::historyRows('client',$id,$this->id($_GET,'history_page')?:1):null,'contracts'=>$id?Contract::listing('','',$id,1):null]);
 }
 public function detail():void{
  $this->secure();$id=$this->id($_GET,'id');$leadId=$this->id($_GET,'lead_id');
  if(array_key_exists('id',$_GET)){if(!$id||!($c=Client::find($id))){$this->missing();return;}$this->render($c,null,$c);return;}
  $lead=null;if($leadId){$lead=Lead::find($leadId);if(!$lead){$this->missing();return;}if($c=Client::forLead($leadId)){$this->redirect('admin/cliente?id='.$c['id'],'Lead já vinculado a este cliente.');}if(!Client::eligible($leadId)){http_response_code(422);$this->render(null,null,[],'Converta o lead ou obtenha o aceite da proposta antes de vinculá-lo.');return;}}
  $this->render(null,$lead,$lead??[]);
 }
 public function save():void{
  $this->secure();$this->csrf();$id=$this->id($_POST,'id');$leadId=$this->id($_POST,'lead_id');$rev=$this->id($_POST,'revision');
  if((($_POST['id']??'')!==''&&!$id)||(($_POST['lead_id']??'')!==''&&!$leadId)){$this->missing();return;}
  $c=$id?Client::find($id):null;$lead=$leadId?Lead::find($leadId):null;if(($id&&!$c)||($leadId&&!$lead)){$this->missing();return;}
  try{$id=Client::save($id,$rev,$leadId,$_POST);$this->redirect('admin/cliente?id='.$id,'Cliente salvo com sucesso.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$fresh=$id?Client::find($id):null;$v=[];foreach(['name','company','email','phone','document','notes'] as $k)$v[$k]=$this->p($_POST,$k,3000);$this->render($fresh,$lead,$fresh&&(int)$fresh['revision']!==$rev?$fresh:$v,$e->getMessage());}
 }
 public function link():void{
  $this->secure();$this->csrf();$id=$this->id($_POST,'client_id');$leadId=$this->id($_POST,'lead_id');$lead=Lead::find($leadId);if(!$lead){$this->missing();return;}
  try{if(($_POST['confirm']??null)!=='1')throw new \InvalidArgumentException('Confirme que o cadastro pertence ao lead.');Client::link($id,$leadId);$this->redirect('admin/cliente?id='.$id,'Lead vinculado ao cliente existente.');}catch(\InvalidArgumentException $e){http_response_code(422);$this->render(null,$lead,$lead,$e->getMessage());}
 }
 public function status():void{
  $this->secure();$this->csrf();$id=$this->id($_POST,'id');$c=Client::find($id);if(!$c){$this->missing();return;}
  try{if(($_POST['confirm']??null)!=='1')throw new \InvalidArgumentException('Confirme a alteração de situação.');Client::status($id,$this->id($_POST,'revision'),$this->p($_POST,'status'));$this->redirect('admin/cliente?id='.$id,'Situação atualizada.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$fresh=Client::find($id);$this->render($fresh,null,$fresh,$e->getMessage());}
 }
}
