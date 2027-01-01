<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{AdminAuth,Csrf,View,ImageUpload,AccessDenied};
use App\Models\{SiteSettings,Media};

final class SettingsController {
    private function param(array $source,string $key):string {return is_string($source[$key]??null)?trim($source[$key]):'';}
    private function tab(string $tab):string {return isset(SiteSettings::TABS[$tab])?$tab:'marca';}
    private function render(string $tab,array $values,string $error='',array $flash=[]):void{
        $fields=SiteSettings::fields($tab);
        $library=array_filter($fields,static fn($def)=>$def[1]==='image')?(new Media())->options():[];
        View::render('admin/settings',['tab'=>$tab,'values'=>$values,'error'=>$error,'flash'=>$flash,'library'=>$library]);
    }
    public function form():void {
        AdminAuth::requirePermission('settings.manage');
        $tab=$this->tab($this->param($_GET,'tab'));
        $flash=$_SESSION['pm_flash']??[];unset($_SESSION['pm_flash']);
        $this->render($tab,SiteSettings::all(),'',is_array($flash)?$flash:[]);
    }
    public function save():void {
        AdminAuth::requirePermission('settings.manage');
        if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf'])){http_response_code(419);exit('Sessão expirada. Atualize a página e tente novamente.');}
        $tab=$this->param($_POST,'tab');
        if(!isset(SiteSettings::TABS[$tab])){http_response_code(422);exit('Seção inválida.');}
        $saved=SiteSettings::all();$input=[];$selected=[];$uploads=[];$form=$saved;
        try{
            foreach(SiteSettings::fields($tab) as $key=>$def){
                if($def[1]!=='image'){
                    if($def[1]==='checkbox')$input[$key]=isset($_POST[$key])?'1':'0';
                    elseif(!is_string($_POST[$key]??null))throw new \InvalidArgumentException('Confira o preenchimento de '.$def[0].'.');
                    else $input[$key]=$_POST[$key];
                    $form[$key]=$input[$key];
                    continue;
                }
                $upload=$_FILES[$key.'_upload']??null;
                $url=$this->param($_POST,$key.'_url');$choice=$this->param($_POST,$key.'_media');
                if(is_array($upload)&&($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
                    $path=ImageUpload::save($upload,'media');$uploads[]=$path;$input[$key]=$path;
                }elseif($url!=='')$input[$key]=ImageUpload::validateUrl($url,false);
                elseif($choice!==''){
                    if(!preg_match('/^[1-9][0-9]*$/D',$choice))throw new \InvalidArgumentException('Seleção de mídia inválida.');
                    $media=(new Media())->find((int)$choice);
                    if(!$media)throw new \InvalidArgumentException('A mídia selecionada não está disponível.');
                    $input[$key]=$media['path'];$selected[$key]=(int)$choice;
                }elseif(isset($_POST[$key.'_remove']))$input[$key]='';
                // Omitted image key means keep whatever is currently saved, including concurrent updates.
            }
            (new SiteSettings())->save($tab,$input,$selected);
            $_SESSION['pm_flash']=['type'=>'success','message'=>'Configurações salvas com sucesso. As mudanças já aparecem no site.'];
            header('Location: '.base_url('admin/configuracoes?tab='.$tab),true,303);exit;
        }catch(\Throwable $e){
            foreach($uploads as $path)ImageUpload::discardNew($path,'media');
            if($e instanceof AccessDenied)throw $e;
            $message=$e instanceof \InvalidArgumentException?$e->getMessage():'Não foi possível salvar as configurações. Confira a conexão e as permissões de upload.';
            http_response_code(422);$this->render($tab,$form,$message);
        }
    }
}
