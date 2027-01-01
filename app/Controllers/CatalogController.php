<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AdminAuth,Csrf,View,ImageUpload,AccessDenied};
use App\Models\{Category,Media};

final class CatalogController {
    private function param(array $source,string $key): string {return is_string($source[$key]??null)?trim($source[$key]):'';}
    private function kind(string $kind): string {return isset(Category::KINDS[$kind])?$kind:'article';}
    private function flash(string $message,string $type='success'):void {$_SESSION['pm_flash']=['message'=>$message,'type'=>$type];}
    private function takeFlash():array {$data=$_SESSION['pm_flash']??[];unset($_SESSION['pm_flash']);return is_array($data)?$data:[];}
    private function redirect(string $path):void {header('Location: '.base_url($path),true,303);exit;}
    private function check():void {
        if (!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada. Atualize a página e tente novamente.');}
    }
    private function id(array $source):int {
        $value=$this->param($source,'id');
        if($value==='')return 0;
        if(!preg_match('/^[1-9][0-9]*$/D',$value)){http_response_code(404);exit('Registro não encontrado.');}
        return (int)$value;
    }
    private function notFound():void {http_response_code(404);exit('Registro não encontrado.');}
    public function categories():void {
        AdminAuth::requirePermission('categories.manage');
        $kind=$this->kind($this->param($_GET,'kind'));$q=mb_substr($this->param($_GET,'q'),0,100);
        $all=(new Category())->all($kind);
        $items=array_values(array_filter($all,static fn($row)=>$q===''||mb_stripos($row['name'].' '.$row['slug'],$q)!==false));
        $total=count($items);$pages=max(1,(int)ceil($total/15));$page=min($pages,max(1,(int)$this->param($_GET,'page')));
        View::render('admin/categories',['kind'=>$kind,'items'=>array_slice($items,($page-1)*15,15),'total'=>$total,'pages'=>$pages,'page'=>$page,'q'=>$q,'flash'=>$this->takeFlash()]);
    }
    public function categoryForm():void {
        AdminAuth::requirePermission('categories.manage');
        $id=$this->id($_GET);$record=$id?(new Category())->find($id):['kind'=>$this->kind($this->param($_GET,'kind')),'sort_order'=>999];
        if(!$record)$this->notFound();
        View::render('admin/category-form',['record'=>$record,'error'=>'']);
    }
    public function categorySave():void {
        AdminAuth::requirePermission('categories.manage');$this->check();
        $record=['id'=>$this->id($_POST),'kind'=>$this->param($_POST,'kind'),'name'=>$this->param($_POST,'name'),'slug'=>$this->param($_POST,'slug'),'sort_order'=>$this->param($_POST,'sort_order')];
        try{
            (new Category())->save($record);$this->flash('Categoria salva com sucesso.');$this->redirect('admin/categorias?kind='.$record['kind']);
        }catch(\InvalidArgumentException $e){
            if($record['id']){
                $existing=(new Category())->find($record['id']);
                if(!$existing)$this->notFound();
                $record['slug']=$existing['slug'];$record['kind']=$existing['kind'];
            }
            http_response_code(422);View::render('admin/category-form',['record'=>$record,'error'=>$e->getMessage()]);
        }
    }
    public function categoryDelete():void {
        AdminAuth::requirePermission('categories.manage');$this->check();$id=$this->id($_POST);
        $repo=new Category();$record=$repo->find($id);if(!$record)$this->notFound();
        try{$repo->delete($id);$this->flash('Categoria excluída.');}
        catch(\InvalidArgumentException $e){$this->flash($e->getMessage(),'danger');}
        $this->redirect('admin/categorias?kind='.$record['kind']);
    }
    public function media():void {
        AdminAuth::requirePermission('media.read');
        $q=mb_substr($this->param($_GET,'q'),0,160);$source=$this->param($_GET,'source');
        if(!in_array($source,['local','external'],true))$source='';
        $result=(new Media())->page($q,$source,max(1,(int)$this->param($_GET,'page')));
        View::render('admin/media',$result+['q'=>$q,'source'=>$source,'flash'=>$this->takeFlash()]);
    }
    public function mediaForm():void {
        $id=$this->id($_GET);
        AdminAuth::requirePermission($id?'media.manage':'media.upload');
        $record=$id?(new Media())->find($id):[];
        if($id&&!$record)$this->notFound();
        View::render('admin/media-form',['record'=>$record??[],'error'=>'']);
    }
    public function mediaSave():void {
        $id=$this->id($_POST);AdminAuth::requirePermission($id?'media.manage':'media.upload');$this->check();
        $repo=new Media();$record=$id?$repo->find($id):[];
        if($id&&!$record)$this->notFound();
        $input=['id'=>$id,'title'=>$this->param($_POST,'title'),'alt_text'=>$this->param($_POST,'alt_text'),'image_url'=>$this->param($_POST,'image_url')];
        $newImage='';
        try{
            if ($id) {
                $repo->edit($id,$input['title'],$input['alt_text']);
                $this->flash('Informações da imagem atualizadas.');
            } else {
                $image=$input['image_url'];$upload=$_FILES['image_upload']??null;
                if(is_array($upload)&&($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){$newImage=ImageUpload::save($upload,'media');$image=$newImage;}
                // The standalone URL field accepts only HTTP(S); local files enter via upload or import.
                elseif($image!=='') $image=ImageUpload::validateUrl($image,false);
                $repo->add($image,$input['title'],$input['alt_text']);
                $this->flash('Imagem disponível na biblioteca.');
            }
            $this->redirect('admin/midias');
        }catch(\Throwable $e){
            if($newImage!=='') ImageUpload::discardNew($newImage,'media');
            if($e instanceof AccessDenied)throw $e;
            $error=$e instanceof \InvalidArgumentException?$e->getMessage():'Não foi possível salvar a imagem. Confira o banco e as permissões de upload.';
            http_response_code(422);View::render('admin/media-form',['record'=>array_merge($record??[],$input),'error'=>$error]);
        }
    }
    public function mediaDelete():void {
        AdminAuth::requirePermission('media.manage');$this->check();
        try {(new Media())->delete($this->id($_POST));$this->flash('Registro removido da biblioteca. O arquivo original foi preservado.');}
        catch(\InvalidArgumentException $e){$this->flash($e->getMessage(),'danger');}
        $this->redirect('admin/midias');
    }
}
