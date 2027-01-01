<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Csrf;
use App\Models\{SiteSettings,Lead};

final class ContactController {
    public function send():void {
        if(session_status()!==PHP_SESSION_ACTIVE)session_start();
        $feedback=static function(string $type,string $message):void{
            $_SESSION['contact_flash']=['type'=>$type,'message'=>$message];
            header('Location: '.base_url('#contato'),true,303);exit;
        };
        if(!is_string($_POST['_csrf']??null)||!Csrf::verify($_POST['_csrf']))$feedback('error','Sessão expirada. Atualize a página e tente novamente.');
        $success='Solicitação recebida! Entraremos em contato em breve.';
        // Honeypot and a per-session delay. Identical submissions are also deduplicated in the database.
        if(!empty($_POST['website']))$feedback('success',$success);
        $now=time();
        if(isset($_SESSION['last_contact_at'])&&$now-(int)$_SESSION['last_contact_at']<60)$feedback('error','Aguarde um minuto antes de enviar outra solicitação.');
        try{$result=Lead::fromWebsite($_POST);}
        catch(\InvalidArgumentException $e){$feedback('error','Confira nome, e-mail, telefone (se informado) e mensagem (mínimo de 10 caracteres).');}
        catch(\Throwable $e){error_log('PrimeMarke: não foi possível registrar a solicitação.');$feedback('error','Não foi possível registrar a solicitação agora. Tente novamente ou utilize outro canal de atendimento.');}
        $_SESSION['last_contact_at']=$now;
        // The durable record is committed before optional notification. Do not report mail
        // failures to a visitor as lost submissions or encourage duplicate requests.
        if($result['created']){
            $state='failed';
            try{
                $cfg=require dirname(__DIR__,2).'/config/mail.php';
                $recipient=SiteSettings::get('contact_form_email')?:$cfg['to'];
                if(!filter_var($recipient,FILTER_VALIDATE_EMAIL)||!filter_var($cfg['from'],FILTER_VALIDATE_EMAIL))$state='unconfigured';
                else{
                    $brand=SiteSettings::get('brand_name');
                    $ref=Lead::reference($result['id']);$email=$result['data']['email'];
                    $subject='=?UTF-8?B?'.base64_encode('Nova solicitação '.$ref.' | '.$brand).'?=';
                    // Keep customer data in the protected panel, not in an e-mail body.
                    $body="Uma nova solicitação foi registrada no painel.\nReferência: $ref\nAcesse Central de Leads para consultar os dados e responder ao cliente.\n";
                    $headers=['From'=>$cfg['from'],'Reply-To'=>$email,'Content-Type'=>'text/plain; charset=UTF-8','X-Mailer'=>'PrimeMarke MVC'];
                    $state=@mail($recipient,$subject,$body,$headers)?'accepted':'failed';
                }
            }catch(\Throwable $e){error_log('PrimeMarke: notificação de lead não enviada.');}
            try{Lead::notification($result['id'],$state);}catch(\Throwable $e){error_log('PrimeMarke: não foi possível atualizar o status de notificação.');}
        }
        $feedback('success',$success);
    }
}
