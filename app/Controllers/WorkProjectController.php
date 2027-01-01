<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AdminAuth,Csrf,View,DeliveryFile};
use App\Models\{WorkProject,Contract,Client,Lead};
final class WorkProjectController{
 private function secure():void{header('Cache-Control: private, no-store');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow, noarchive');header('X-Content-Type-Options: nosniff');AdminAuth::requirePermission('work.manage');}
 private function p(array $d,string $k,int $max=180):string{$v=$d[$k]??'';return is_string($v)&&mb_check_encoding($v,'UTF-8')?mb_substr(trim($v),0,$max):'';}
 private function id(array $d,string $k):int{$v=$this->p($d,$k,40);return preg_match('/^[1-9][0-9]{0,17}$/D',$v)?(int)$v:0;}
 private function csrf():void{if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada ou arquivo acima do limite do PHP. Atualize a página.');}}
 private function flash():array{$f=$_SESSION['pm_flash']??[];unset($_SESSION['pm_flash']);return is_array($f)?$f:[];}
 private function redirect(string $path,string $text):void{$_SESSION['pm_flash']=['type'=>'success','message'=>$text];header('Location: '.base_url($path),true,303);exit;}
 private function missing():void{http_response_code(404);View::render('admin/work-missing',[]);}
 public function index():void{
  $this->secure();$q=$this->p($_GET,'q');$status=$this->p($_GET,'status');$owner=$this->id($_GET,'owner_id');if(!isset(WorkProject::STATUSES[$status])&&$status!=='overdue')$status='';
  View::render('admin/work-projects',['q'=>$q,'status'=>$status,'owner'=>$owner,'owners'=>WorkProject::owners(),'listing'=>WorkProject::listing($q,$status,$owner,$this->id($_GET,'page')?:1),'stats'=>WorkProject::stats(),'flash'=>$this->flash()]);
 }
 private function render(?array $p,array $c,array $values,string $error=''):void{
  View::render('admin/work-project-form',['project'=>$p,'contract'=>$c,'values'=>$values,'owners'=>WorkProject::owners(),'detail'=>$p?WorkProject::details((int)$p['id'],$this->id($_GET,'history_page')?:1):null,'progress'=>$p?WorkProject::progress((int)$p['id']):null,'flash'=>$this->flash(),'error'=>$error]);
 }
 public function detail():void{
  $this->secure();$id=$this->id($_GET,'id');$cid=$this->id($_GET,'contract_id');
  if(isset($_GET['id'])){if(!$id||!($p=WorkProject::find($id))){$this->missing();return;}$this->render($p,Contract::find((int)$p['contract_id']),$p);return;}
  if(!$cid){
   $q=$this->p($_GET,'q');$where=["t.status='active'",'t.start_date<=?','(t.end_date IS NULL OR t.end_date>=?)',"c.status='active'",'p.id IS NULL'];$args=[Lead::today(),Lead::today()];
   if($q!==''){$where[]="(t.title LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR c.company LIKE ? ESCAPE '!')";$l=Client::like($q);array_push($args,$l,$l,$l);}
   $list=Client::paginate('contracts t JOIN clients c ON c.id=t.client_id LEFT JOIN work_projects p ON p.contract_id=t.id','t.id,t.title,t.start_date,t.end_date,c.name AS client_name',$where,$args,$this->id($_GET,'page')?:1,'t.id DESC');
   View::render('admin/work-select',['listing'=>$list,'q'=>$q]);return;
  }
  $c=Contract::find($cid);if(!$c){$this->missing();return;}
  if($p=WorkProject::forContract($cid)){$this->redirect('admin/projeto-operacional?id='.$p['id'],'Contrato já possui projeto.');}
  if($c['effective']!=='active'||$c['client_status']!=='active'){http_response_code(422);$this->render(null,$c,[],'Somente contratos vigentes de clientes ativos podem originar projetos.');return;}
  $this->render(null,$c,['title'=>mb_substr($c['title'],0,160),'description'=>'','owner_id'=>'','start_date'=>Lead::today(),'due_date'=>$c['end_date']??'','template'=>'1']);
 }
 public function save():void{
  $this->secure();$this->csrf();$id=$this->id($_POST,'id');$cid=$this->id($_POST,'contract_id');$rev=$this->id($_POST,'revision');
  if((($_POST['id']??'')!==''&&!$id)||(!$id&&!$cid)){$this->missing();return;}
  $p=$id?WorkProject::find($id):null;if($id&&!$p){$this->missing();return;}$c=Contract::find($p?(int)$p['contract_id']:$cid);if(!$c){$this->missing();return;}
  try{$saved=WorkProject::save($id,$rev,$cid,$_POST);$this->redirect('admin/projeto-operacional?id='.$saved,'Projeto salvo com sucesso.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$fresh=$id?WorkProject::find($id):null;$v=[];foreach(['title','description','owner_id','start_date','due_date','template'] as $k)$v[$k]=$this->p($_POST,$k,5000);$this->render($fresh,$c,$fresh&&(int)$fresh['revision']!==$rev?$fresh:$v,$e->getMessage());}
 }
 public function action():void{
  $this->secure();$this->csrf();$pid=$this->id($_POST,'project_id');$p=WorkProject::find($pid);if(!$p){$this->missing();return;}
  $r=$this->id($_POST,'revision');$id=$this->id($_POST,'child_id');$stage=$this->id($_POST,'stage_id');$action=$this->p($_POST,'action');
  try{
   if((($_POST['child_id']??'')!==''&&!$id)|| (($_POST['stage_id']??'')!==''&&!$stage))throw new \InvalidArgumentException('Identificador inválido.');
   if(in_array($action,['review','status'],true)&&($_POST['confirm']??null)!=='1')throw new \InvalidArgumentException('Confirme a operação.');
   switch($action){
    case 'stage':WorkProject::stage($pid,$r,$id,$_POST);break;
    case 'task':WorkProject::task($pid,$r,$id,$stage,$_POST);break;
    case 'task_state':WorkProject::taskState($pid,$r,$id,$this->p($_POST,'status'));break;
    case 'delivery':WorkProject::delivery($pid,$r,$id,$stage,$_POST);break;
    case 'upload':WorkProject::upload($pid,$r,$id,$_POST,is_array($_FILES['file']??null)?$_FILES['file']:[]);break;
    case 'review':WorkProject::review($pid,$r,$id,$this->p($_POST,'status'),$_POST);break;
    case 'status':WorkProject::change($pid,$r,$this->p($_POST,'status'),$_POST);break;
    case 'note':WorkProject::note($pid,$r,$_POST);break;
    default:throw new \InvalidArgumentException('Operação desconhecida.');
   }
   $anchor=match($action){'stage','task','task_state'=>'#etapas','delivery','upload','review'=>'#entregas','note'=>'#historico',default=>''};
   $this->redirect('admin/projeto-operacional?id='.$pid.$anchor,'Alteração registrada no projeto.');
  }catch(\InvalidArgumentException $e){http_response_code(422);$fresh=WorkProject::find($pid);$this->render($fresh,Contract::find((int)$fresh['contract_id']),$fresh,$e->getMessage());}
 }
 public function download():void{
  $this->secure();$v=WorkProject::version($this->id($_GET,'id'));if(!$v){$this->missing();return;}$path=DeliveryFile::path($v['storage_name']);
  $hash=is_file($path)&&is_readable($path)?@hash_file('sha256',$path):false;
  if(!is_string($hash)||@filesize($path)!==(int)$v['size_bytes']||!hash_equals($v['sha256'],$hash)){http_response_code(404);exit('Arquivo indisponível ou integridade não confirmada. Confira o backup de entregas.');}
  header('Content-Type: application/octet-stream');header('Content-Disposition: attachment; filename="entrega-'.(int)$v['id'].'.'.strtolower(pathinfo($v['original_name'],PATHINFO_EXTENSION)).'"; filename*=UTF-8\'\''.rawurlencode($v['original_name']));header('Content-Length: '.(int)$v['size_bytes']);readfile($path);
 }
}
