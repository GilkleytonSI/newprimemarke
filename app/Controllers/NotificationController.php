<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{AdminAuth,PortalAuth,Csrf,View};
use App\Models\Notification;

final class NotificationController {
    private bool $portal;
    public function __construct(bool $portal){$this->portal=$portal;}
    private function root():string{return $this->portal?'portal/notificacoes':'admin/notificacoes';}
    private function headers():void{
        header('Cache-Control: private, no-store, max-age=0');
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex,nofollow,noarchive');
        header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');
        if($this->portal)header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'");
    }
    private function account():array{
        $this->headers();
        if($this->portal)return PortalAuth::requireUser();
        AdminAuth::requireLogin();return AdminAuth::user();
    }
    private function value(array $d,string $key):string{
        $v=$d[$key]??'';return is_string($v)&&strlen($v)<=80?$v:'';
    }
    private function flash(string $message,string $type='success'):void{
        $_SESSION['pm_notification_flash']=['message'=>$message,'type'=>$type];
    }
    private function redirect(string $target=''):void{
        header('Location: '.base_url($target?:$this->root()),true,303);exit;
    }
    public function index():void{
        $account=$this->account();$n=new Notification($this->portal,$account);
        $all=$n->all();$modules=$n->modules();$preferences=$n->preferences();
        $module=$this->value($_GET,'module');if(!isset($modules[$module]))$module='';
        $priority=$this->value($_GET,'priority');if(!isset(Notification::PRIORITIES[$priority]))$priority='';
        $status=$this->value($_GET,'status');if(!in_array($status,['unread','read'],true))$status='';
        $filtered=array_values(array_filter($all,static fn($e)=>($module===''||$e['module']===$module)&&($priority===''||$e['priority']===$priority)&&($status===''||($status==='read')===$e['read'])));
        $pages=max(1,(int)ceil(count($filtered)/20));$raw=$this->value($_GET,'page');$page=preg_match('/^[0-9]{1,7}$/D',$raw)?max(1,min($pages,(int)$raw)):1;
        $flash=$_SESSION['pm_notification_flash']??[];unset($_SESSION['pm_notification_flash']);
        View::render('notifications/index',['account'=>$account,'isPortal'=>$this->portal,'root'=>$this->root(),'modules'=>$modules,'preferences'=>$preferences,'stats'=>['total'=>count($all),'unread'=>$n->unread(),'high'=>count(array_filter($all,static fn($e)=>!$e['read']&&$e['priority']==='high'))],'items'=>array_slice($filtered,($page-1)*20,20),'matched'=>count($filtered),'page'=>$page,'pages'=>$pages,'module'=>$module,'priority'=>$priority,'status'=>$status,'flash'=>$flash]);
    }
    public function count():void{
        $this->headers();
        header('Content-Type: application/json; charset=UTF-8');
        $lastSeen=$_SESSION['pm_portal_seen']??null;
        $account=$this->portal?PortalAuth::user():AdminAuth::user();
        // Silent polling must not extend the customer's inactivity timeout.
        if($account&&$this->portal&&is_int($lastSeen))$_SESSION['pm_portal_seen']=$lastSeen;
        if(!$account){http_response_code(401);echo '{"error":"auth"}';return;}
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        try{echo json_encode(['unread'=>(new Notification($this->portal,$account))->unread()],JSON_THROW_ON_ERROR);}
        catch(\Throwable $e){error_log('PrimeMarke: notificações indisponíveis ('.$e->getCode().').');http_response_code(503);echo '{"error":"unavailable"}';}
    }
    public function action():void{
        $account=$this->account();
        if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada. Atualize a página.');}
        $n=new Notification($this->portal,$account);
        $action=$this->value($_POST,'action');
        if($action==='preferences'){
            $enabled=$_POST['enabled']??[];
            if(!is_array($enabled)||count($enabled)>count(Notification::MODULES)||count(array_filter($enabled,'is_string'))!==count($enabled)){
                $this->flash('Preferências inválidas.','error');$this->redirect();
            }
            $n->savePreferences($enabled);$this->flash('Preferências atualizadas.');$this->redirect();
        }
        if($action==='all'){
            $n->markAll();$this->flash('Notificações disponíveis marcadas como lidas.');$this->redirect();
        }
        $key=$this->value($_POST,'key');
        if(!preg_match('/^[a-f0-9]{64}$/D',$key)||!in_array($action,['read','unread','open'],true)||!($item=$n->find($key))){
            $this->flash('Essa notificação não está mais disponível.','error');$this->redirect();
        }
        $n->mark($key,$action!=='unread');
        if($action==='open')$this->redirect($item['path']);
        $this->flash($action==='unread'?'Marcada como não lida.':'Marcada como lida.');$this->redirect();
    }
}
