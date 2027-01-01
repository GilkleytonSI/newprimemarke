<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AdminAuth,Csrf,View,ContractPdf};
use App\Models\{Client,Contract,Proposal,Lead};
final class ContractController{
 private function secure():void{header('Cache-Control: private, no-store');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow, noarchive');header('X-Content-Type-Options: nosniff');AdminAuth::requirePermission('contracts.manage');}
 private function p(array $d,string $key,int $max=180):string{$v=$d[$key]??'';return is_string($v)&&mb_check_encoding($v,'UTF-8')?mb_substr(trim($v),0,$max):'';}
 private function id(array $d,string $k):int{$v=$this->p($d,$k,40);return preg_match('/^[1-9][0-9]{0,17}$/D',$v)?(int)$v:0;}
 private function csrf():void{if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada. Atualize a página.');}}
 private function flash():array{$f=$_SESSION['pm_flash']??[];unset($_SESSION['pm_flash']);return is_array($f)?$f:[];}
 private function redirect(string $path,string $text):void{$_SESSION['pm_flash']=['type'=>'success','message'=>$text];header('Location: '.base_url($path),true,303);exit;}
 private function missing():void{http_response_code(404);View::render('admin/crm-missing',['module'=>'contracts']);}
 public function index():void{
  $this->secure();$q=$this->p($_GET,'q');$status=$this->p($_GET,'status');$clientId=$this->id($_GET,'client_id');if(!isset(Contract::STATUSES[$status])&&$status!=='due')$status='';
  View::render('admin/contracts',['q'=>$q,'status'=>$status,'clientId'=>$clientId,'client'=>$clientId?Client::find($clientId):null,'listing'=>Contract::listing($q,$status,$clientId,$this->id($_GET,'page')?:1),'stats'=>Contract::stats(),'flash'=>$this->flash()]);
 }
 private function render(?array $c,array $p,array $v,string $error=''):void{
  $client=$c?Client::find((int)$c['client_id']):Client::forLead((int)$p['lead_id']);
  View::render('admin/contract-form',['contract'=>$c,'proposal'=>$p,'client'=>$client,'values'=>$v,'error'=>$error,'flash'=>$this->flash(),'history'=>$c?Client::historyRows('contract',(int)$c['id'],$this->id($_GET,'history_page')?:1):null]);
 }
 public function detail():void{
  $this->secure();$id=$this->id($_GET,'id');$pid=$this->id($_GET,'proposal_id');
  if(isset($_GET['id'])){if(!$id||!($c=Contract::find($id))){$this->missing();return;}$p=Proposal::find((int)$c['proposal_id']);$this->render($c,$p,$c);return;}
  if(!$pid){
   $q=$this->p($_GET,'q');$where=["p.status='accepted'","t.id IS NULL"];$args=[];
   if($q!==''){$where[]="(p.title LIKE ? ESCAPE '!' OR l.name LIKE ? ESCAPE '!' OR l.company LIKE ? ESCAPE '!')";$like=Client::like($q);$args=[$like,$like,$like];}
   $listing=Client::paginate('proposals p JOIN leads l ON l.id=p.lead_id LEFT JOIN contracts t ON t.proposal_id=p.id LEFT JOIN client_leads cl ON cl.lead_id=p.lead_id LEFT JOIN clients c ON c.id=cl.client_id','p.id,p.lead_id,p.title,p.total_cents,l.name,c.id AS client_id,c.status AS client_status',$where,$args,$this->id($_GET,'page')?:1,'p.id DESC');
   View::render('admin/contract-select',['listing'=>$listing,'q'=>$q]);return;
  }
  $p=Proposal::find($pid);if(!$p||$p['status']!=='accepted'){$this->missing();return;}
  if($c=Contract::forProposal($pid)){$this->redirect('admin/contrato?id='.$c['id'],'Esta proposta já possui contrato.');}
  $this->render(null,$p,['title'=>mb_substr('Contrato — '.$p['title'],0,160),'start_date'=>Lead::today(),'end_date'=>'','terms'=>'']);
 }
 public function save():void{
  $this->secure();$this->csrf();$id=$this->id($_POST,'id');if(($_POST['id']??'')!==''&&!$id){$this->missing();return;}
  $c=$id?Contract::find($id):null;if($id&&!$c){$this->missing();return;}$pid=$c?(int)$c['proposal_id']:$this->id($_POST,'proposal_id');$p=Proposal::find($pid);if(!$p||$p['status']!=='accepted'){$this->missing();return;}$rev=$this->id($_POST,'revision');
  try{$saved=Contract::save($id,$rev,$pid,$_POST);$this->redirect('admin/contrato?id='.$saved,'Minuta do contrato salva.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$fresh=$id?Contract::find($id):null;$v=[];foreach(['title','start_date','end_date','terms'] as $k)$v[$k]=$this->p($_POST,$k,5000);$this->render($fresh,$p,$fresh&&((int)$fresh['revision']!==$rev||$fresh['status']!=='draft')?$fresh:$v,$e->getMessage());}
 }
 public function status():void{
  $this->secure();$this->csrf();$id=$this->id($_POST,'id');$c=Contract::find($id);if(!$c){$this->missing();return;}
  try{if(($_POST['confirm']??null)!=='1')throw new \InvalidArgumentException('Confirme a operação.');Contract::change($id,$this->id($_POST,'revision'),$this->p($_POST,'status'),$_POST);$this->redirect('admin/contrato?id='.$id,'Situação do contrato atualizada.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$c=Contract::find($id);$this->render($c,Proposal::find((int)$c['proposal_id']),$c,$e->getMessage());}
 }
 public function pdf():void{
  $this->secure();$c=Contract::find($this->id($_GET,'id'));if(!$c){$this->missing();return;}
  $data=ContractPdf::render($c);header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="'.Contract::ref((int)$c['id']).'.pdf"');header('Content-Length: '.strlen($data));echo $data;
 }
}
