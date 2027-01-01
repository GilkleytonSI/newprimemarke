<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AdminAuth,PortalAuth,Csrf,View,SupportFile};
use App\Models\{SupportTicket,Client,PortalProject,WorkProject};
final class SupportController{
 public function __construct(private bool $portal){}
 private function secure():array{
  header('Cache-Control: private, no-store, max-age=0');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow, noarchive');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');
  if($this->portal){header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'");return PortalAuth::requireUser();}
  AdminAuth::requirePermission('support.manage');return AdminAuth::user();
 }
 private function prefix():string{return $this->portal?'portal':'admin';}
 private function cid(array $a):?int{return $this->portal?(int)$a['client_id']:null;}
 private function p(array $d,string $k,int $max=180):string{$v=$d[$k]??'';return is_string($v)&&mb_check_encoding($v,'UTF-8')?mb_substr(trim($v),0,$max):'';}
 private function id(array $d,string $k):int{$v=$d[$k]??'';return is_string($v)&&preg_match('/^[1-9][0-9]{0,17}$/D',$v)?(int)$v:0;}
 private function optionalId(array $d,string $k):int{if(!isset($d[$k])||$d[$k]==='')return 0;$id=$this->id($d,$k);if(!$id)throw new \InvalidArgumentException('Identificador inválido.');return $id;}
 private function csrf():void{if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada ou arquivo acima do limite do PHP. Atualize a página.');}}
 private function flash():array{$f=$_SESSION['support_flash']??[];unset($_SESSION['support_flash']);return is_array($f)?$f:[];}
 private function redirect(int $id,string $message):void{$_SESSION['support_flash']=['message'=>$message];header('Location: '.base_url($this->prefix().'/solicitacao?id='.$id),true,303);exit;}
 private function render(string $view,array $a,array $vars=[]):void{View::render('support/'.$view,['portal'=>$this->portal,'account'=>$a,'prefix'=>$this->prefix(),'flash'=>$this->flash(),'error'=>'']+$vars);}
 private function missing(array $a):void{http_response_code(404);$this->render('missing',$a);}
 private function upload():?array{if(!isset($_FILES['attachment']))return null;if(!is_array($_FILES['attachment'])||!is_int($_FILES['attachment']['error']??null))throw new \InvalidArgumentException('Anexo inválido.');return $_FILES['attachment'];}
 public function index():void{
  $a=$this->secure();$f=['q'=>$this->p($_GET,'q'),'status'=>$this->p($_GET,'status'),'priority'=>$this->p($_GET,'priority'),'unread'=>$this->p($_GET,'unread')==='1'?'1':'','client_id'=>$this->portal?0:$this->id($_GET,'client_id'),'project_id'=>$this->id($_GET,'project_id'),'assigned_to'=>$this->id($_GET,'assigned_to')];$cid=$this->cid($a);
  $this->render('list',$a,['listing'=>SupportTicket::listing($cid,$f,$this->id($_GET,'page')?:1),'filters'=>$f,'stats'=>SupportTicket::stats($cid),'staff'=>$this->portal?[]:SupportTicket::staff()]);
 }
 private function form(array $a,int $cid,int $pid,array $values=[],string $error=''):void{
  $client=$cid?Client::find($cid):null;if($cid&&(!$client||$client['status']!=='active'||($this->portal&&$cid!==$this->cid($a)))){$this->missing($a);return;}
  if($pid&&(!$client||!SupportTicket::projectAllowed($pid,$cid))){$this->missing($a);return;}
  $q=$this->p($_GET,'q');$page=$this->id($_GET,'page')?:1;
  $projects=$cid?SupportTicket::projects($cid,$q,$page):null;
  View::render('support/new',['portal'=>$this->portal,'account'=>$a,'prefix'=>$this->prefix(),'flash'=>$this->flash(),'error'=>$error,'client'=>$client,'selectedProject'=>$pid?PortalProject::find($pid,$cid):null,'pid'=>$pid,'clients'=>$cid?null:SupportTicket::clients($q,$page),'projects'=>$projects,'q'=>$q,'staff'=>$this->portal?[]:SupportTicket::staff(),'values'=>$values]);
 }
 public function newForm():void{
  $a=$this->secure();try{$cid=$this->cid($a)??$this->optionalId($_GET,'client_id');$pid=$this->optionalId($_GET,'project_id');if(!$this->portal&&!$cid&&$pid){$p=WorkProject::find($pid);$cid=(int)($p['client_id']??0);}$this->form($a,$cid,$pid);}catch(\InvalidArgumentException $e){$this->missing($a);}
 }
 public function create():void{
  $a=$this->secure();$this->csrf();$cid=0;$pid=0;
  try{$cid=$this->optionalId($_POST,'client_id');$pid=$this->optionalId($_POST,'project_id');if($this->portal&&$cid!==$this->cid($a))throw new \InvalidArgumentException('Cliente inválido.');$id=SupportTicket::open($this->cid($a),$cid,$pid,$_POST,$this->upload());$this->redirect($id,'Solicitação registrada com sucesso.');}
  catch(\InvalidArgumentException $e){http_response_code(422);if($this->portal)$cid=(int)$a['client_id'];if(!SupportTicket::projectAllowed($pid,$cid))$pid=0;$this->form($a,$cid,$pid,$_POST,$e->getMessage());}
 }
 private function show(array $a,int $id,string $error='',bool $mark=true):void{
  $cid=$this->cid($a);$t=SupportTicket::find($id,$cid);if(!$t){$this->missing($a);return;}
  $messages=SupportTicket::messages($id,$cid,$this->id($_GET,'page')?:1);
  if($mark&&$messages['page']===1&&$messages['items'])SupportTicket::markRead($id,$cid,(int)end($messages['items'])['id']);
  View::render('support/detail',['portal'=>$this->portal,'account'=>$a,'prefix'=>$this->prefix(),'flash'=>$this->flash(),'error'=>$error,'ticket'=>$t,'messages'=>$messages,'staff'=>$this->portal?[]:SupportTicket::staff()]);
 }
 public function detail():void{$a=$this->secure();$this->show($a,$this->id($_GET,'id'));}
 private function action(string $action):void{
  $a=$this->secure();$this->csrf();$id=$this->id($_POST,'id');$cid=$this->cid($a);$rev=$this->id($_POST,'revision');if(!SupportTicket::find($id,$cid)){$this->missing($a);return;}
  try{
   if($action==='reply'){if($this->portal&&isset($_POST['internal']))throw new \InvalidArgumentException('Operação inválida.');SupportTicket::reply($cid,$id,$rev,$_POST,$this->upload());}
   elseif($action==='update'&&!$this->portal){if(($_POST['confirm']??'')!=='1')throw new \InvalidArgumentException('Confirme a alteração.');SupportTicket::update($id,$rev,$_POST);}
   elseif($action==='close'&&$this->portal){if(($_POST['confirm']??'')!=='1')throw new \InvalidArgumentException('Confirme o encerramento.');SupportTicket::closeByClient((int)$cid,$id,$rev);}
   else throw new \InvalidArgumentException('Operação inválida.');
   $this->redirect($id,'Atendimento atualizado.');
  }catch(\InvalidArgumentException $e){http_response_code(422);$this->show($a,$id,$e->getMessage(),false);}
 }
 public function reply():void{$this->action('reply');}
 public function update():void{$this->action('update');}
 public function close():void{$this->action('close');}
 public function download():void{$a=$this->secure();$file=SupportTicket::attachment($this->id($_GET,'id'),$this->cid($a));if(!$file){$this->missing($a);return;}SupportFile::download($file);}
}
