<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AdminAuth,PortalAuth,Csrf,View};
use App\Models\{RecurringService as Service,Client,Contract};

final class RecurringServiceController {
    public function __construct(private bool $portal){}
    private function secure():array{
        header('Cache-Control: private, no-store, max-age=0');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex,nofollow,noarchive');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');
        if($this->portal){
            header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'");
            return PortalAuth::requireUser();
        }
        AdminAuth::requirePermission('services.manage');return AdminAuth::user();
    }
    private function prefix():string{return $this->portal?'portal':'admin';}
    private function p(array $d,string $k,int $max=180):string{$v=$d[$k]??'';return is_string($v)&&mb_check_encoding($v,'UTF-8')?mb_substr(trim($v),0,$max):'';}
    private function id(array $d,string $k):int{return Service::id($this->p($d,$k,100));}
    private function csrf():void{if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada. Atualize a página.');}}
    private function render(string $view,array $a,array $vars=[],string $error=''):void{
        $flash=$_SESSION['service_flash']??[];unset($_SESSION['service_flash']);
        View::render('services/'.$view,['account'=>$a,'portal'=>$this->portal,'prefix'=>$this->prefix(),'flash'=>$flash,'error'=>$error]+$vars);
    }
    private function missing(array $a):void{http_response_code(404);$this->render('missing',$a);}
    private function redirect(int $id,string $message):void{$_SESSION['service_flash']=['message'=>$message];header('Location: '.base_url('admin/servico?id='.$id),true,303);exit;}
    public function index():void{
        $a=$this->secure();$cid=$this->portal?(int)$a['client_id']:null;
        $f=['q'=>$this->p($_GET,'q'),'status'=>$this->p($_GET,'status'),'kind'=>$this->p($_GET,'kind'),'client_id'=>$this->portal?0:$this->id($_GET,'client_id'),'contract_id'=>$this->portal?0:$this->id($_GET,'contract_id'),'owner_id'=>$this->portal?0:$this->id($_GET,'owner_id')];
        if(!isset(Service::KINDS[$f['kind']]))$f['kind']='';if(!isset(Service::STATES[$f['status']]))$f['status']='';
        $this->render('list',$a,['filters'=>$f,'listing'=>Service::listing($cid,$f,$this->id($_GET,'page')?:1),'stats'=>$this->portal?[]:Service::stats(),'staff'=>$this->portal?[]:Service::users(),'clientFilter'=>$f['client_id']?Client::find($f['client_id']):null,'contractFilter'=>$f['contract_id']?Contract::find($f['contract_id']):null]);
    }
    public function newForm():void{
        $a=$this->secure();$cid=$this->id($_GET,'client_id');$contract=$this->id($_GET,'contract_id');
        if($contract){$c=Contract::find($contract);if(!$c||($cid&&$cid!==(int)$c['client_id'])){$this->missing($a);return;}$cid=(int)$c['client_id'];}
        if(!$cid){$q=$this->p($_GET,'q');$this->render('choose',$a,['q'=>$q,'clients'=>Client::listing($q,'active',$this->id($_GET,'page')?:1)]);return;}
        $c=Client::find($cid);if(!$c||$c['status']!=='active'){$this->missing($a);return;}
        $this->editView($a,Service::defaults($cid,$contract));
    }
    private function editView(array $a,array $row,string $err='',array $input=[]):void{
        $id=(int)$row['id'];$cid=(int)$row['client_id'];$c=Client::find($cid);
        if(!$c){$this->missing($a);return;}
        $this->render('detail',$a,['service'=>$row,'client'=>$c,'contracts'=>Service::contracts($cid),'staff'=>Service::users(),'history'=>$id?Service::history($id,$this->id($_GET,'history_page')?:1):null,'renewals'=>$id?Service::renewals($id,null,$this->id($_GET,'page')?:1):null,'input'=>$input],$err);
    }
    public function detail():void{
        $a=$this->secure();$id=$this->id($_GET,'id');$cid=$this->portal?(int)$a['client_id']:null;
        $r=$id?Service::find($id,$cid):null;if(!$r){$this->missing($a);return;}
        if($this->portal){$this->render('portal',$a,['service'=>$r,'renewals'=>Service::renewals($id,$cid,$this->id($_GET,'page')?:1)]);return;}
        $this->editView($a,$r);
    }
    public function save():void{
        $a=$this->secure();$this->csrf();$raw=$this->p($_POST,'id');$id=$this->id($_POST,'id');$cid=$this->id($_POST,'client_id');
        if(($raw!==''&&$raw!=='0'&&!$id)||!$cid||!Client::find($cid)||($id&&!($r=Service::find($id)))){$this->missing($a);return;}
        $r=$id?$r:Service::defaults($cid);
        if((int)$r['client_id']!==$cid){$this->missing($a);return;}
        try{$id=Service::save($id,$this->id($_POST,'revision'),$cid,$_POST);$this->redirect($id,'Serviço salvo com sucesso.');}
        catch(\InvalidArgumentException $e){http_response_code(422);
            // Do not overwrite a newer version after an optimistic-lock failure.
            if($id&&(int)$r['revision']!==$this->id($_POST,'revision')){$this->editView($a,$r,$e->getMessage());return;}
            $input=[];foreach(['title','kind','resource_label','supplier','cycle_months','start_date','next_due','charge','cost','contract_id','owner_id','internal_notes','public_note','portal_visible','reason','request_key'] as $k)$input[$k]=$this->p($_POST,$k,5000);
            $input['revision']=$this->id($_POST,'revision');$this->editView($a,$r,$e->getMessage(),$input);
        }
    }
    public function action():void{
        $a=$this->secure();$this->csrf();$id=$this->id($_POST,'id');$r=$id?Service::find($id):null;if(!$r){$this->missing($a);return;}
        try{
            $action=$this->p($_POST,'action');$rev=$this->id($_POST,'revision');
            if($action==='renew'){Service::renew($id,$rev,$_POST);$this->redirect($id,'Renovação registrada. Confira o próximo vencimento e os lançamentos vinculados.');}
            if($action==='status'){Service::status($id,$rev,$_POST);$this->redirect($id,'Situação atualizada, sem modificar cobranças ou despesas existentes.');}
            throw new \InvalidArgumentException('Ação inválida.');
        }catch(\InvalidArgumentException $e){http_response_code(422);$this->editView($a,Service::find($id)??$r,$e->getMessage());}
    }
}
