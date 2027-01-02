<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AdminAuth,Csrf,View};
use App\Models\{CommercialCatalog as Catalog,Proposal};
final class CommercialCatalogController {
 private function secure():void{AdminAuth::requirePermission('commercial.manage');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');header('X-Robots-Tag: noindex, nofollow');}
 private function p(array $a,string $k,int $max=3000):string{$v=$a[$k]??'';return is_string($v)&&mb_check_encoding($v,'UTF-8')?mb_substr(trim($v),0,$max):'';}
 private function id(array $a,string $k):int{return Catalog::id($this->p($a,$k,100));}
 private function page(string $key='page'):int{return $this->id($_GET,$key)?:1;}
 private function check():void{if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada. Atualize a página.');}}
 private function flash():array{$f=$_SESSION['pm_flash']??[];unset($_SESSION['pm_flash']);return is_array($f)?$f:[];}
 private function render(string $view,array $data=[],string $error=''):void{View::render('commercial/'.$view,$data+['flash'=>$this->flash(),'error'=>$error]);}
 private function missing():void{http_response_code(404);$this->render('missing');}
 private function redirect(string $url,string $message):void{$_SESSION['pm_flash']=['type'=>'success','message'=>$message];header('Location: '.base_url($url),true,303);exit;}
 private function filters():array{return ['q'=>$this->p($_GET,'q',180),'kind'=>$this->p($_GET,'kind',32),'status'=>$this->p($_GET,'status',32),'billing_unit'=>$this->p($_GET,'billing_unit',32),'category_id'=>$this->id($_GET,'category_id')?:''];}
 public function index():void{$this->secure();$f=$this->filters();$this->render('list',['filters'=>$f,'listing'=>Catalog::listing($f,$this->page()),'categories'=>Catalog::categories(),'stats'=>Catalog::stats()]);}
 private function itemForm(array $item,array $input=[],string $error=''):void{$id=(int)$item['id'];$this->render('form',['item'=>$item,'input'=>$input,'categories'=>Catalog::categories(),'history'=>$id?Catalog::history($id,$this->page('history_page')):null,'uses'=>$id?Catalog::uses($id,$this->page('uses_page')):null],$error);}
 public function detail():void{$this->secure();$id=$this->id($_GET,'id');$item=isset($_GET['id'])?($id?Catalog::find($id):null):Catalog::defaults();if(!$item){$this->missing();return;}$this->itemForm($item);}
 public function save():void{
  $this->secure();$this->check();$id=$this->id($_POST,'id');$rev=$this->id($_POST,'revision');
  if(!is_string($_POST['id']??null)||($_POST['id']!==''&&!$id)){http_response_code(422);exit('Identificador inválido.');}
  $item=$id?Catalog::find($id):Catalog::defaults();if(!$item){$this->missing();return;}
  try{$saved=Catalog::save($id,$rev,$_POST);$this->redirect('admin/catalogo-comercial/item?id='.$saved,'Item comercial salvo.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$fresh=$id?Catalog::find($id):$item;if(!$fresh){$this->missing();return;}$input=[];if(!$id||(int)$fresh['revision']===$rev){foreach(['request_key','title','description','kind','billing_unit','category_id','price','cost','status','internal_notes','reason'] as $k)$input[$k]=$this->p($_POST,$k);}$this->itemForm($fresh,$input,$e->getMessage());}
 }
 public function categories():void{$this->secure();$q=$this->p($_GET,'q',100);$this->render('categories',['q'=>$q,'listing'=>Catalog::categoryListing($q,$this->page())]);}
 public function category():void{$this->secure();$id=$this->id($_GET,'id');$category=isset($_GET['id'])?($id?Catalog::category($id):null):['id'=>0,'name'=>'','active'=>1,'revision'=>0];if(!$category){$this->missing();return;}$this->render('category',['category'=>$category,'input'=>[]]);}
 public function saveCategory():void{
  $this->secure();$this->check();$id=$this->id($_POST,'id');$rev=$this->id($_POST,'revision');
  if(!is_string($_POST['id']??null)||($_POST['id']!==''&&!$id)){http_response_code(422);exit('Identificador inválido.');}
  $category=$id?Catalog::category($id):['id'=>0,'name'=>'','active'=>1,'revision'=>0];if(!$category){$this->missing();return;}
  try{$saved=Catalog::saveCategory($id,$rev,$_POST);$this->redirect('admin/catalogo-comercial/categoria?id='.$saved,'Categoria comercial salva.');}
  catch(\InvalidArgumentException $e){http_response_code(422);$fresh=$id?Catalog::category($id):$category;if(!$fresh){$this->missing();return;}$input=(!$id||(int)$fresh['revision']===$rev)?['name'=>$this->p($_POST,'name'),'status'=>$this->p($_POST,'status')]:[];$this->render('category',['category'=>$fresh,'input'=>$input],$e->getMessage());}
 }
 public function lookup():void{
  $this->secure();AdminAuth::requirePermission('proposals.manage');
  $f=$this->filters();$r=Catalog::listing($f,$this->page(),true);
  $r['items']=array_map(static fn($i)=>['id'=>(string)$i['id'],'revision'=>(string)$i['revision'],'ref'=>Catalog::ref((int)$i['id']),'title'=>$i['title'],'description'=>Catalog::lineDescription($i['description'],$i['billing_unit']),'kind'=>Catalog::KINDS[$i['kind']],'unit_label'=>Catalog::UNITS[$i['billing_unit']],'category'=>$i['category_name']??'','unit_price'=>Proposal::decimal((int)$i['price_cents']),'price_cents'=>(int)$i['price_cents'],'cost_cents'=>(int)$i['cost_cents']],$r['items']);
  header('Content-Type: application/json; charset=utf-8');echo json_encode($r,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
 }
}
