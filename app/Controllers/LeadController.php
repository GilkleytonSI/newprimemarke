<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AdminAuth,Csrf,View};
use App\Models\Lead;

final class LeadController {
    private function auth(string $permission='leads.manage'):void{
        header('Cache-Control: private, no-store');
        header('Referrer-Policy: no-referrer');
        AdminAuth::requirePermission($permission);
    }
    private function check():void{
        if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada. Atualize a página e tente novamente.');}
    }
    private function param(array $data,string $key):string{return is_string($data[$key]??null)?trim($data[$key]):'';}
    private function intParam(array $data,string $key,int $default=0):int{
        $value=$this->param($data,$key);
        return preg_match('/^[1-9][0-9]{0,17}$/D',$value)?(int)$value:$default;
    }
    private function redirect(string $path,string $message):void{
        $_SESSION['pm_flash']=['type'=>'success','message'=>$message];header('Location: '.base_url($path),true,303);exit;
    }
    private function flash():array{$flash=$_SESSION['pm_flash']??[];unset($_SESSION['pm_flash']);return is_array($flash)?$flash:[];}
    private function missing():void{http_response_code(404);View::render('admin/lead-missing');}
    private function filters():array{
        $filters=[];
        $q=$this->param($_GET,'q');$filters['q']=mb_check_encoding($q,'UTF-8')?mb_substr($q,0,180):'';
        foreach(['status'=>Lead::STATUSES,'source'=>Lead::SOURCES,'priority'=>Lead::PRIORITIES,'return'=>['due'=>1,'today'=>1,'overdue'=>1,'future'=>1]] as $key=>$choices){
            $v=$this->param($_GET,$key);$filters[$key]=isset($choices[$v])?$v:'';
        }
        $owner=$this->param($_GET,'owner');$filters['owner']=$owner==='none'||preg_match('/^[1-9][0-9]{0,17}$/D',$owner)?$owner:'';
        return $filters;
    }
    public function index():void{
        $this->auth();$filters=$this->filters();
        View::render('admin/leads',['filters'=>$filters,'listing'=>Lead::listing($filters,$this->intParam($_GET,'page',1)),'summary'=>Lead::summary(),'owners'=>Lead::options(),'flash'=>$this->flash()]);
    }
    private function defaults():array{return ['name'=>'','email'=>'','phone'=>'','company'=>'','service'=>'','message'=>'','source'=>'other','status'=>'new','priority'=>'normal','assigned_to'=>null,'follow_up'=>null];}
    private function render(?array $lead,array $values,string $error='',array $note=[]):void{
        $timeline=$lead?Lead::timeline((int)$lead['id'],$this->intParam($_GET,'history_page',1)):['items'=>[],'page'=>1,'pages'=>1,'total'=>0];
        View::render('admin/lead-form',['lead'=>$lead,'values'=>$values,'timeline'=>$timeline,'owners'=>Lead::options(),'flash'=>$this->flash(),'error'=>$error,'note'=>$note]);
    }
    public function detail():void{
        $this->auth();
        if(!array_key_exists('id',$_GET)){$this->render(null,$this->defaults());return;}
        $id=$this->intParam($_GET,'id');$lead=$id?Lead::find($id):null;
        if(!$lead){$this->missing();return;}
        $this->render($lead,$lead);
    }
    public function save():void{
        $this->auth();$this->check();
        $rawId=$this->param($_POST,'id');$id=$this->intParam($_POST,'id');
        if(isset($_POST['id'])&&(!is_string($_POST['id'])||($rawId!==''&&!$id))){http_response_code(422);exit('Identificador inválido.');}
        $lead=$id?Lead::find($id):null;
        if($id&&!$lead){$this->missing();return;}
        $revision=$this->intParam($_POST,'revision');
        try{
            if($lead){Lead::update($id,$revision,$_POST);$this->redirect('admin/lead?id='.$id,'Solicitação atualizada com sucesso.');}
            $id=Lead::create($_POST);$this->redirect('admin/lead?id='.$id,'Solicitação cadastrada com sucesso.');
        }catch(\InvalidArgumentException $e){
            http_response_code(422);
            $current=$lead?Lead::find((int)$lead['id']):null;
            if($lead&&!$current){$this->missing();return;}
            $values=$current??$this->defaults();
            if(!$current||(int)$current['revision']===$revision){
                foreach(array_keys($this->defaults()) as $key)if(is_string($_POST[$key]??null)&&($key!=='source'||!$current))$values[$key]=mb_substr($_POST[$key],0,3000);
            }
            $this->render($current,$values,$e->getMessage());
        }
    }
    public function interaction():void{
        $this->auth();$this->check();$id=$this->intParam($_POST,'id');$lead=$id?Lead::find($id):null;
        if(!$lead){$this->missing();return;}
        try{Lead::addNote($id,$_POST);$this->redirect('admin/lead?id='.$id.'#historico','Interação registrada no histórico.');}
        catch(\InvalidArgumentException $e){http_response_code(422);$this->render($lead,$lead,$e->getMessage(),['event_type'=>$this->param($_POST,'event_type'),'description'=>mb_substr($this->param($_POST,'description'),0,3000)]);}
    }
    public function delete():void{
        $this->auth('leads.delete');$this->check();$id=$this->intParam($_POST,'id');$lead=$id?Lead::find($id):null;
        if(!$lead){$this->missing();return;}
        if($this->param($_POST,'confirm')!=='1'){http_response_code(422);$this->render($lead,$lead,'Confirme a exclusão definitiva da solicitação e do histórico.');return;}
        try{Lead::delete($id,$this->intParam($_POST,'revision'));$this->redirect('admin/leads','Solicitação e histórico excluídos.');}
        catch(\InvalidArgumentException $e){http_response_code(422);$fresh=Lead::find($id);if(!$fresh){$this->missing();return;}$this->render($fresh,$fresh,$e->getMessage());}
    }
}
