<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AdminAuth,Csrf,View,ImageUpload,AccessDenied,Permissions};
use App\Models\{Project,Article,User,Media};

final class AdminController {
    private function redirect(string $path): void { header('Location: '.base_url($path),true,303); exit; }
    private function check(): void {
        if (!is_string($_POST['_csrf']??null) || !Csrf::verify($_POST['_csrf'])) { http_response_code(419); exit('Sessão expirada. Atualize a página e tente novamente.'); }
    }
    private function flash(string $msg, string $type='success'): void { $_SESSION['pm_flash']=['message'=>$msg,'type'=>$type]; }
    private function takeFlash(): array {
        $flash=$_SESSION['pm_flash']??[]; unset($_SESSION['pm_flash']);
        return is_array($flash)?$flash:($flash?['message'=>(string)$flash,'type'=>'success']:[]);
    }
    private function param(array $source,string $key): string { return is_string($source[$key]??null)?trim($source[$key]):''; }
    private function notFound(string $name): void { http_response_code(404); exit($name.' não encontrado.'); }
    public function loginForm(): void { if(AdminAuth::logged())$this->redirect('admin'); View::render('admin/login',['flash'=>$this->takeFlash()]); }
    public function login(): void {
        $this->check();
        $count=(int)($_SESSION['pm_login_attempts']??0);$since=(int)($_SESSION['pm_login_since']??time());
        if(time()-$since>900){$count=0;$since=time();}
        if($count>=5){http_response_code(429);View::render('admin/login',['error'=>'Muitas tentativas. Tente novamente em 15 minutos.']);return;}
        if(AdminAuth::login($this->param($_POST,'email'),is_string($_POST['password']??null)?$_POST['password']:'')){unset($_SESSION['pm_login_attempts'],$_SESSION['pm_login_since']);$this->redirect('admin');}
        $_SESSION['pm_login_attempts']=$count+1;$_SESSION['pm_login_since']=$since;
        View::render('admin/login',['error'=>'E-mail ou senha inválidos, ou conta indisponível.','email'=>$this->param($_POST,'email')]);
    }
    public function logout(): void { $this->check();AdminAuth::logout();$this->redirect('admin/login'); }
    public function index(): void {
        AdminAuth::requirePermission('content.read');
        if(AdminAuth::can('strategy.manage')){(new StrategicDashboardController())->index();return;}
        $this->contentOverview();
    }
    public function contentOverview(): void {
        AdminAuth::requirePermission('content.read');
        View::render('admin/dashboard',['projects'=>(new Project())->all(),'articles'=>(new Article())->all(),'flash'=>$this->takeFlash()]);
    }
    private function listFilters(array $items,array $categories): array {
        $q=mb_substr($this->param($_GET,'q'),0,120);$category=$this->param($_GET,'category');$status=$this->param($_GET,'status');
        if(!isset($categories[$category]))$category='';
        if(!in_array($status,['published','draft'],true))$status='';
        $result=array_values(array_filter($items,static function($item)use($q,$category,$status){
            if($category!==''&&$item['category']!==$category)return false;
            if($status!==''&&(!empty($item['published'])!==($status==='published')))return false;
            return $q===''||mb_stripos($item['title'].' '.($item['summary']??$item['description']??''),$q)!==false;
        }));
        $pages=max(1,(int)ceil(count($result)/12));$page=min($pages,max(1,(int)$this->param($_GET,'page')));
        return ['items'=>array_slice($result,($page-1)*12,12),'total'=>count($result),'page'=>$page,'pages'=>$pages,'q'=>$q,'category'=>$category,'status'=>$status,'categories'=>$categories,'flash'=>$this->takeFlash()];
    }
    public function projects(): void {AdminAuth::requirePermission('content.read');View::render('admin/list',$this->listFilters((new Project())->all(),\App\Models\Category::labels('project'))+['kind'=>'project']);}
    public function articles(): void {AdminAuth::requirePermission('content.read');View::render('admin/list',$this->listFilters((new Article())->all(),\App\Models\Category::labels('article'))+['kind'=>'article']);}
    public function form(): void {
        AdminAuth::requirePermission('content.edit');$id=$this->param($_GET,'id');$project=$id!==''?(new Project())->find($id):null;
        if($id!==''&&!$project)$this->notFound('Projeto');
        if (!empty($project['published'])&&!AdminAuth::can('content.publish')) throw new AccessDenied('Editores não podem alterar conteúdo publicado.');
        View::render('admin/form',['project'=>$project??[],'error'=>'']);
    }
    public function articleForm(): void {
        AdminAuth::requirePermission('content.edit');$id=$this->param($_GET,'id');$article=$id!==''?(new Article())->find($id):null;
        if($id!==''&&!$article)$this->notFound('Artigo');
        if (!empty($article['published'])&&!AdminAuth::can('content.publish')) throw new AccessDenied('Editores não podem alterar conteúdo publicado.');
        View::render('admin/article-form',['article'=>$article??[],'error'=>'']);
    }
    private function input(string $kind,array $existing): array {
        $fields=$kind==='article'?['id','title','slug','summary','content','category','author','date']:['id','title','description','category','type','technologies','link','order'];
        $input=[];foreach($fields as $field)$input[$field]=$this->param($_POST,$field);
        $input['published']=isset($_POST['published']);$input['featured']=isset($_POST['featured']);
        $input['image']=$existing['image']??'';
        if(isset($_POST['remove_image']))$input['image']='';
        if($this->param($_POST,'image_url')!=='')$input['image']=$this->param($_POST,'image_url');
        return $input;
    }
    private function saveRecord(string $kind): void {
        AdminAuth::requirePermission('content.edit');$this->check();
        $isArticle=$kind==='article';$repo=$isArticle?new Article():new Project();
        $folder='media';$route=$isArticle?'admin/artigos':'admin/projetos';
        $id=$this->param($_POST,'id');$existing=$id!==''?$repo->find($id):null;
        if($id!==''&&!$existing)$this->notFound($isArticle?'Artigo':'Projeto');
        $input=$this->input($kind,$existing??[]);$newImage='';
        $draftOnly=!AdminAuth::can('content.publish');
        if ($draftOnly && (!empty($existing['published']) || $input['published'] || $input['featured'])) throw new AccessDenied('Editores só podem criar e editar rascunhos.');
        try {
            $selected=$this->param($_POST,'media_id');
            $upload=$_FILES['image_upload']??null;
            $hasUpload=is_array($upload)&&($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
            $input['media_id']=0;
            if (!$hasUpload && $selected!=='' && $this->param($_POST,'image_url')==='') {
                if (!preg_match('/^[1-9][0-9]*$/D',$selected)) throw new \InvalidArgumentException('Seleção de imagem inválida.');
                $chosen=(new Media())->find((int)$selected);
                if (!$chosen) throw new \InvalidArgumentException('Mídia não encontrada.');
                $input['image']=$chosen['path'];$input['media_id']=(int)$selected;
            }
            if($hasUpload){$newImage=ImageUpload::save($upload,$folder);$input['image']=$newImage;$input['media_id']=0;}
            $repo->save($input,$draftOnly);
            $this->flash($isArticle?'Artigo salvo com sucesso.':'Projeto salvo com sucesso.');$this->redirect($route);
        } catch(\Throwable $e) {
            if($newImage!==''){ImageUpload::discardNew($newImage,$folder);$input['image']=$existing['image']??'';$input['media_id']=0;}
            if ($e instanceof AccessDenied) throw $e;
            $error=$e instanceof \InvalidArgumentException?$e->getMessage():'Não foi possível salvar. Confira a conexão com o banco e as permissões de upload.';
            if(!($e instanceof \InvalidArgumentException))error_log('PrimeMarke: falha ao gravar conteúdo.');
            http_response_code(422);
            View::render($isArticle?'admin/article-form':'admin/form',[($isArticle?'article':'project')=>array_merge($existing??[],$input),'error'=>$error]);
        }
    }
    public function save(): void {$this->saveRecord('project');}
    public function articleSave(): void {$this->saveRecord('article');}
    private function action(string $kind, string $action): void {
        AdminAuth::requirePermission($action==='delete'?'content.delete':'content.publish');$this->check();
        $isArticle=$kind==='article';$repo=$isArticle?new Article():new Project();$id=$this->param($_POST,'id');
        try {
            if($action==='delete')$repo->delete($id);else $repo->toggle($id);
            $this->flash($action==='delete'?($isArticle?'Artigo excluído.':'Projeto excluído.'):'Status atualizado.');
        }catch(\Throwable $e){if ($e instanceof AccessDenied) throw $e;$this->flash($e instanceof \InvalidArgumentException?$e->getMessage():'Não foi possível atualizar o registro.','danger');}
        $this->redirect($isArticle?'admin/artigos':'admin/projetos');
    }
    public function toggle(): void {$this->action('project','toggle');}
    public function delete(): void {$this->action('project','delete');}
    public function articleToggle(): void {$this->action('article','toggle');}
    public function articleDelete(): void {$this->action('article','delete');}
    public function users(): void {
        AdminAuth::requirePermission('users.manage');
        $q=mb_substr($this->param($_GET,'q'),0,120);$role=$this->param($_GET,'role');$status=$this->param($_GET,'status');
        if(!isset(Permissions::ROLES[$role]))$role='';
        if(!in_array($status,['active','inactive'],true))$status='';
        $all=(new User())->all();
        $items=array_values(array_filter($all,static function($u)use($q,$role,$status){
            if($role!==''&&$u['role']!==$role)return false;
            if($status!==''&&$u['active']!==($status==='active'))return false;
            return $q===''||mb_stripos($u['name'].' '.$u['email'],$q)!==false;
        }));
        $pages=max(1,(int)ceil(count($items)/12));$page=min($pages,max(1,(int)$this->param($_GET,'page')));
        View::render('admin/users',['items'=>array_slice($items,($page-1)*12,12),'total'=>count($items),'page'=>$page,'pages'=>$pages,'q'=>$q,'role'=>$role,'status'=>$status,'flash'=>$this->takeFlash()]);
    }
    public function userForm(): void {
        AdminAuth::requirePermission('users.manage');
        $raw=$this->param($_GET,'id');
        if($raw!==''&&(!preg_match('/^[0-9]+$/D',$raw)||(int)$raw<1))$this->notFound('Usuário');
        $user=$raw!==''?(new User())->find((int)$raw):null;
        if($raw!==''&&!$user)$this->notFound('Usuário');
        if($user && $user['id']===AdminAuth::user()['id'])$this->redirect('admin/perfil');
        View::render('admin/user-form',['user'=>$user??[],'error'=>'']);
    }
    public function userSave(): void {
        AdminAuth::requirePermission('users.manage');$this->check();
        $raw=$this->param($_POST,'id');
        if($raw!==''&&(!preg_match('/^[0-9]+$/D',$raw)||(int)$raw<1))$this->notFound('Usuário');
        $input=['id'=>(int)$raw,'name'=>$this->param($_POST,'name'),'email'=>$this->param($_POST,'email'),'role'=>$this->param($_POST,'role'),'active'=>isset($_POST['active'])];
        $password=is_string($_POST['password']??null)?$_POST['password']:'';
        $confirmation=is_string($_POST['password_confirmation']??null)?$_POST['password_confirmation']:'';
        try {
            if($password!==$confirmation)throw new \InvalidArgumentException('As senhas não conferem.');
            (new User())->save($input+['password'=>$password],AdminAuth::user()['id']);
            $this->flash('Usuário salvo com sucesso.');$this->redirect('admin/usuarios');
        } catch (\InvalidArgumentException $e) {
            http_response_code(422);View::render('admin/user-form',['user'=>$input,'error'=>$e->getMessage()]);
        }
    }
    public function profile(): void {
        AdminAuth::requirePermission('profile');
        View::render('admin/profile',['user'=>AdminAuth::user(),'error'=>'']);
    }
    public function profileSave(): void {
        AdminAuth::requirePermission('profile');$this->check();
        $user=AdminAuth::user();$name=$this->param($_POST,'name');$email=$this->param($_POST,'email');
        $current=is_string($_POST['current_password']??null)?$_POST['current_password']:'';
        $password=is_string($_POST['password']??null)?$_POST['password']:'';
        $confirm=is_string($_POST['password_confirmation']??null)?$_POST['password_confirmation']:'';
        try {
            if($password!==$confirm)throw new \InvalidArgumentException('As senhas não conferem.');
            (new User())->changeProfile($user['id'],$name,$email,$current,$password);
            AdminAuth::logout();$this->flash('Perfil atualizado. Entre novamente.');$this->redirect('admin/login');
        }catch(\InvalidArgumentException $e){
            http_response_code(422);View::render('admin/profile',['user'=>array_merge($user,['name'=>$name,'email'=>$email]),'error'=>$e->getMessage()]);
        }
    }
}
