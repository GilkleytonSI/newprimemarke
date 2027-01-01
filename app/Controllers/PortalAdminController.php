<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AdminAuth,Csrf,View};
use App\Models\{Client,PortalAccount,PortalProject,WorkProject,SiteSettings};
final class PortalAdminController{
 private function secure():void{header('Cache-Control: private, no-store');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow, noarchive');AdminAuth::requirePermission('portal.manage');}
 private function p(array $d,string $k):string{$v=$d[$k]??'';return is_string($v)&&mb_check_encoding($v,'UTF-8')?trim($v):'';}
 private function id(array $d,string $k):int{$v=$this->p($d,$k);return preg_match('/^[1-9][0-9]{0,17}$/D',$v)?(int)$v:0;}
 private function confirm():void{if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada. Atualize a página.');}if(($_POST['confirm']??null)!=='1')throw new \InvalidArgumentException('Confirme a operação.');}
 private function redirect(string $path,string $message,string $type='success'):void{$_SESSION['pm_flash']=['type'=>$type,'message'=>$message];header('Location: '.base_url($path),true,303);exit;}
 public function account():void{
  $this->secure();$id=$this->id($_POST,'client_id');$c=Client::find($id);if(!$c){http_response_code(404);exit('Cliente não encontrado.');}
  try{$this->confirm();$action=$this->p($_POST,'action');if($action==='invite'){
    $token=PortalAccount::invite($id);$_SESSION['portal_invite_once']=['client_id'=>$id,'token'=>$token,'created'=>time()];
    $this->redirect('admin/cliente?id='.$id.'#portal','Convite gerado. Copie o link na seção Portal do Cliente.');
   }elseif($action==='disable'){PortalAccount::disable($id);unset($_SESSION['portal_invite_once']);$this->redirect('admin/cliente?id='.$id.'#portal','Acesso ao portal revogado.');}
   throw new \InvalidArgumentException('Ação inválida.');
  }catch(\InvalidArgumentException $e){$this->redirect('admin/cliente?id='.$id.'#portal',$e->getMessage(),'danger');}
 }
 public function project():void{
  $this->secure();$pid=$this->id($_POST,'project_id');$p=WorkProject::find($pid);if(!$p){http_response_code(404);exit('Projeto não encontrado.');}
  try{$this->confirm();PortalProject::visibility($pid,$this->id($_POST,'revision'),$_POST);$this->redirect('admin/projeto-operacional?id='.$pid.'#portal','Visibilidade do portal atualizada.');}
  catch(\InvalidArgumentException $e){$this->redirect('admin/projeto-operacional?id='.$pid.'#portal',$e->getMessage(),'danger');}
 }
 public function share():void{
  $this->secure();$pid=$this->id($_POST,'project_id');$p=WorkProject::find($pid);if(!$p){http_response_code(404);exit('Projeto não encontrado.');}
  try{$this->confirm();PortalProject::release($pid,$this->id($_POST,'revision'),$this->id($_POST,'version_id'),$this->p($_POST,'mode'),$_POST);$this->redirect('admin/projeto-operacional?id='.$pid.'#entregas','Compartilhamento atualizado.');}
  catch(\InvalidArgumentException $e){$this->redirect('admin/projeto-operacional?id='.$pid.'#entregas',$e->getMessage(),'danger');}
 }
}
