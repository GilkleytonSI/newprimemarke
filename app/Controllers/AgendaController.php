<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AdminAuth,PortalAuth,Csrf,View};
use App\Models\{Agenda,Client};

final class AgendaController {
    private bool $portal;
    public function __construct(bool $portal){$this->portal=$portal;}
    private function root():string{return $this->portal?'portal/agenda':'admin/agenda';}
    private function auth():array{
        header('Cache-Control: private, no-store, max-age=0');header('X-Robots-Tag: noindex,nofollow,noarchive');header('Referrer-Policy: no-referrer');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');
        if($this->portal){
            header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'");
            return PortalAuth::requireUser();
        }
        AdminAuth::requirePermission('agenda.manage');return AdminAuth::user();
    }
    private function val(array $d,string $k,int $max=80):string{
        $v=$d[$k]??'';return is_string($v)&&strlen($v)<=$max&&mb_check_encoding($v,'UTF-8')?$v:'';
    }
    private function notFound():void{http_response_code(404);echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Compromisso não encontrado</title><h1>Compromisso não encontrado</h1></html>';}
    public function index():void{
        $account=$this->auth();$client=$this->portal?(int)$account['client_id']:null;
        $month=Agenda::month($this->val($_GET,'month'));
        $sources=['manual'=>Agenda::SOURCES['manual']];foreach(Agenda::deadlineQueries($client) as $k=>$unused)$sources[$k]=Agenda::SOURCES[$k];
        $statusOptions=Agenda::STATUSES+['deadline'=>'Prazo em aberto'];
        $filters=[];foreach(['source'=>$sources,'status'=>$statusOptions,'kind'=>Agenda::KINDS,'priority'=>Agenda::PRIORITIES] as $k=>$options){$v=$this->val($_GET,$k);$filters[$k]=isset($options[$v])?$v:'';}
        $filters['owner']=$this->portal?0:Agenda::id($this->val($_GET,'owner'));
        $result=Agenda::monthItems($month,$client,$filters);$items=$result['items'];
        $day=Agenda::date($this->val($_GET,'day'));if($day&&$day->format('Y-m')!==$month->format('Y-m'))$day=null;
        $days=[];$end=$month->modify('+1 month');
        foreach($items as $item){
            $d=max($month,new \DateTimeImmutable(substr($item['starts_at'],0,10),Agenda::tz()));
            $last=$item['ends_at']?new \DateTimeImmutable($item['ends_at'],Agenda::tz()):$d->modify('+1 day');
            for(;$d<$end&&$d<$last;$d=$d->modify('+1 day'))$days[$d->format('Y-m-d')][]=$item;
        }
        $list=$day?($days[$day->format('Y-m-d')]??[]):$items;
        $pages=max(1,(int)ceil(count($list)/25));$page=max(1,min($pages,Agenda::id($this->val($_GET,'page'))?:1));
        $today=Agenda::now()->format('Y-m-d');$stats=['total'=>count($items),'today'=>count($days[$today]??[]),'open'=>count(array_filter($items,static fn($i)=>in_array($i['status'],['scheduled','confirmed','deadline'],true))),'done'=>count(array_filter($items,static fn($i)=>$i['status']==='completed'))];
        View::render('agenda/index',['account'=>$account,'isPortal'=>$this->portal,'root'=>$this->root(),'month'=>$month,'day'=>$day,'days'=>$days,'today'=>$today,'stats'=>$stats,'sources'=>$sources,'statusOptions'=>$statusOptions,'filters'=>$filters,'users'=>$this->portal?[]:Agenda::users(),'items'=>array_slice($list,($page-1)*25,25),'matched'=>count($list),'pages'=>$pages,'page'=>$page,'truncated'=>$result['truncated']]);
    }
    private function form(array $account,array $event,string $error='',bool $saved=false):void{
        $relation=$event['relation']??(($event['relation_type']??'none')==='none'?'':$event['relation_type'].':'.$event['relation_id']);
        $refs=[];foreach(Agenda::RELATIONS as $type=>$unused)$refs[$type]=Agenda::refs($type);
        if($relation!==''){
            try{$r=Agenda::reference($relation);$id=(string)$r['id'];$type=$r['type'];if(!in_array($id,array_map('strval',array_column($refs[$type],'id')),true))array_unshift($refs[$type],$r);}
            catch(\InvalidArgumentException $e){$relation='';if(!$error)$error='O vínculo anterior não está disponível. Selecione outro registro e revise a publicação.';}
        }
        $event['relation']=$relation;
        View::render('agenda/form',['account'=>$account,'event'=>$event,'refs'=>$refs,'users'=>Agenda::users(),'history'=>(int)$event['id']?Agenda::history((int)$event['id']):[],'error'=>$error,'saved'=>$saved]);
    }
    public function detail():void{
        $account=$this->auth();$raw=$this->val($_GET,'id');$id=Agenda::id($raw);
        if($this->portal||$raw!==''){
            if(!$id||!($event=Agenda::find($id,$this->portal?(int)$account['client_id']:null))){$this->notFound();return;}
            if($this->portal){View::render('agenda/detail',['account'=>$account,'event'=>$event]);return;}
        }else{
            $relation=$this->val($_GET,'relation');$event=Agenda::defaults($this->val($_GET,'date'),$relation);
        }
        $saved=!empty($_SESSION['pm_agenda_saved']);unset($_SESSION['pm_agenda_saved']);$this->form($account,$event,'',$saved);
    }
    public function save():void{
        $account=$this->auth();if($this->portal){http_response_code(403);return;}
        if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada. Atualize a página.');}
        $raw=$this->val($_POST,'id');$id=Agenda::id($raw);$revision=Agenda::id($this->val($_POST,'revision'));
        if(($raw!==''&&$raw!=='0'&&!$id)||($id&&(!$revision||!($old=Agenda::find($id))))){$this->notFound();return;}
        try{$id=Agenda::save($id,$revision,$_POST);$_SESSION['pm_agenda_saved']=true;header('Location: '.base_url('admin/agenda/evento?id='.$id),true,303);exit;}
        catch(\InvalidArgumentException $e){
            // Keep user input, but do not silently replace a stale revision.
            $event=$id?$old:Agenda::defaults();
            foreach(['title','kind','priority','status','starts_at','ends_at','assigned_to','relation','location','meeting_url','internal_notes','public_title','public_note','reminder_days'] as $k)$event[$k]=$this->val($_POST,$k,20000);
            $event['portal_visible']=$this->val($_POST,'portal_visible')==='1'?1:0;$event['revision']=$revision;
            http_response_code(422);$this->form($account,$event,$e->getMessage());
        }
    }
    public function refs():void{
        $this->auth();header('Content-Type: application/json; charset=UTF-8');
        $type=$this->val($_GET,'type');$q=$this->val($_GET,'q',240);
        $rows=Agenda::refs($type,$q);
        echo json_encode(array_map(static fn($r)=>['value'=>$type.':'.$r['id'],'label'=>'#'.$r['id'].' · '.$r['label'],'shareable'=>(bool)$r['shareable']],$rows),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
    }
}
