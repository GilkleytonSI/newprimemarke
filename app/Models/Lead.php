<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\{Database,AdminAuth,AccessDenied};
use PDO;

final class Lead {
    public const STATUSES=['new'=>'Novo','contacting'=>'Em atendimento','waiting'=>'Aguardando retorno','quoted'=>'Orçamento enviado','won'=>'Convertido','lost'=>'Perdido'];
    public const SOURCES=['website'=>'Formulário do site','whatsapp'=>'WhatsApp','instagram'=>'Instagram','facebook'=>'Facebook','phone'=>'Telefone','referral'=>'Indicação','other'=>'Outro'];
    public const PRIORITIES=['low'=>'Baixa','normal'=>'Normal','high'=>'Alta'];
    public const EVENTS=['created'=>'Cadastro','status'=>'Mudança de status','assignment'=>'Responsável','follow_up'=>'Retorno','priority'=>'Prioridade','details'=>'Dados atualizados','note'=>'Observação interna','contact'=>'Contato realizado','proposal'=>'Orçamento / negociação'];
    public const NOTES=['note'=>'Observação interna','contact'=>'Contato realizado','proposal'=>'Orçamento / negociação'];
    public const NOTIFICATIONS=['pending'=>'Pendente','accepted'=>'Aceito pelo serviço de e-mail','unconfigured'=>'E-mail não configurado','failed'=>'Falha no envio','not_applicable'=>'Não se aplica'];
    private const FIELDS=['name'=>'Nome','email'=>'E-mail','phone'=>'Telefone/WhatsApp','company'=>'Empresa','service'=>'Serviço','message'=>'Descrição da solicitação'];
    public static function today():string {return (new \DateTimeImmutable('now',new \DateTimeZone('America/Fortaleza')))->format('Y-m-d');}
    public static function date(?string $v):string{return $v?date('d/m/Y',strtotime($v)):'Sem data';}
    public static function dateTime(string $v):string{return (new \DateTimeImmutable($v,new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('America/Fortaleza'))->format('d/m/Y H:i');}
    public static function reference(int $id):string{return 'PM-'.str_pad((string)$id,5,'0',STR_PAD_LEFT);}
    public static function closed(string $status):bool{return in_array($status,['won','lost'],true);}
    public static function phoneUrl(string $phone):string {
        $digits=preg_replace('/\D/','',$phone);
        return $digits!==''?'tel:'.(str_starts_with($phone,'+')?'+':'').$digits:'';
    }
    /** Only generate click-to-chat when the stored number includes an explicit international prefix. */
    public static function whatsappUrl(string $phone):string {
        $digits=preg_replace('/\D/','',$phone);
        return str_starts_with(trim($phone),'+') && preg_match('/^[1-9][0-9]{7,14}$/D',$digits)?'https://wa.me/'.$digits:'';
    }
    private static function field(array $d,string $key,int $max,bool $required=false,bool $multiline=false):string{
        $v=$d[$key]??'';
        if(!is_string($v)||!mb_check_encoding($v,'UTF-8'))throw new \InvalidArgumentException('Campo inválido: '.(self::FIELDS[$key]??$key).'.');
        $v=trim($v);
        if(mb_strlen($v)>$max||($required&&$v==='')||preg_match($multiline?'/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/':'/[\x00-\x1F\x7F]/',$v))
            throw new \InvalidArgumentException('Confira '.(self::FIELDS[$key]??$key).' e o limite de '.$max.' caracteres.');
        return $v;
    }
    public static function contactData(array $d,bool $website=false):array{
        $v=['name'=>self::field($d,'name',120,true),'email'=>self::field($d,'email',254,$website),'phone'=>self::field($d,'phone',35),'company'=>self::field($d,'company',160),'service'=>self::field($d,'service',100),'message'=>self::field($d,'message',3000,true,true)];
        if(mb_strlen($v['name'])<2 || ($website&&mb_strlen($v['message'])<10))throw new \InvalidArgumentException('Informe nome e descrição da solicitação (no site, mensagem de pelo menos 10 caracteres).');
        if($v['email']!==''&&!filter_var($v['email'],FILTER_VALIDATE_EMAIL))throw new \InvalidArgumentException('Informe um e-mail válido.');
        if($v['phone']!==''&&(!preg_match('/^\+?[0-9() .-]+$/D',$v['phone'])||!preg_match('/^[1-9][0-9]{7,14}$/D',preg_replace('/\D/','',$v['phone']))))throw new \InvalidArgumentException('Informe um telefone válido de 8 a 15 dígitos. Para WhatsApp direto, inclua +DDI e DDD.');
        if($v['email']===''&&$v['phone']==='')throw new \InvalidArgumentException('Informe ao menos um e-mail ou telefone.');
        if($website)$v['company']='';
        return $v;
    }
    public static function options():array {
        return Database::pdo()->query("SELECT id,name,active,role FROM users WHERE role IN ('admin','superadmin') OR id IN (SELECT assigned_to FROM leads WHERE assigned_to IS NOT NULL) ORDER BY active DESC,name,id")->fetchAll();
    }
    public static function eligible(array $user):bool{return (bool)$user['active']&&in_array($user['role'],['superadmin','admin'],true);}
    private static function management(array $d):array{
        $status=self::field($d,'status',20,true);$priority=self::field($d,'priority',20,true);
        if(!isset(self::STATUSES[$status],self::PRIORITIES[$priority]))throw new \InvalidArgumentException('Status ou prioridade inválidos.');
        $assigned=self::field($d,'assigned_to',20);
        if($assigned!==''&&!preg_match('/^[1-9][0-9]{0,17}$/D',$assigned))throw new \InvalidArgumentException('Responsável inválido.');
        $due=self::field($d,'follow_up',10);
        if($due!==''){
            $date=\DateTimeImmutable::createFromFormat('!Y-m-d',$due);
            if(!$date||$date->format('Y-m-d')!==$due||$due<'1000-01-01')throw new \InvalidArgumentException('Data de retorno inválida.');
        }
        return ['status'=>$status,'priority'=>$priority,'assigned_to'=>$assigned===''?null:(int)$assigned,'follow_up'=>self::closed($status)||$due===''?null:$due];
    }
    private static function owner(PDO $db,?int $id,?int $previous=null):string{
        if(!$id)return 'Sem responsável';
        $s=$db->prepare('SELECT name,role,active FROM users WHERE id=?');$s->execute([$id]);$u=$s->fetch();
        if(!$u||(!self::eligible($u)&&$id!==$previous))throw new \InvalidArgumentException('Selecione um administrador ativo.');
        return $u['name'];
    }
    private static function actor(string $permission):array{
        $actor=AdminAuth::user(true);
        if(!$actor||!AdminAuth::can($permission))throw new AccessDenied('Você não tem permissão para esta ação.');
        return $actor;
    }
    private static function history(PDO $db,int $id,?array $actor,string $event,string $description):void{
        $s=$db->prepare('INSERT INTO lead_history (lead_id,actor_id,actor_name,event_type,description) VALUES (?,?,?,?,?)');
        $s->execute([$id,$actor['id']??null,$actor['name']??'Formulário público',$event,$description]);
    }
    public static function fromWebsite(array $d):array{
        $v=self::contactData($d,true);
        $hash=hash('sha256',json_encode($v,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        return Database::write(static function(PDO $db)use($v,$hash):array {
            // Do not store IP addresses. Deduplicate identical requests in a short window.
            $dupe=$db->prepare("SELECT id FROM leads WHERE submission_hash=? AND created_at>=UTC_TIMESTAMP()-INTERVAL 10 MINUTE ORDER BY id DESC LIMIT 1");
            $dupe->execute([$hash]);$id=$dupe->fetchColumn();
            if($id!==false)return ['id'=>(int)$id,'created'=>false,'data'=>$v];
            $s=$db->prepare("INSERT INTO leads (name,email,phone,company,service,message,source,notification,submission_hash) VALUES (?,?,?,?,?,?,'website','pending',?)");
            $s->execute([...array_values($v),$hash]);$id=(int)$db->lastInsertId();
            self::history($db,$id,null,'created','Solicitação recebida pelo formulário público.');
            return ['id'=>$id,'created'=>true,'data'=>$v];
        });
    }
    public static function notification(int $id,string $status):void{
        if(!in_array($status,['accepted','failed','unconfigured'],true))throw new \InvalidArgumentException('Notificação inválida.');
        $s=Database::pdo()->prepare("UPDATE leads SET notification=? WHERE id=? AND notification='pending'");$s->execute([$status,$id]);
    }
    public static function create(array $d):int{
        $v=self::contactData($d);$m=self::management($d);$source=self::field($d,'source',20,true);
        if($source==='website'||!isset(self::SOURCES[$source]))throw new \InvalidArgumentException('Origem inválida para cadastro manual.');
        return Database::write(static function(PDO $db)use($v,$m,$source):int {
            $actor=self::actor('leads.manage');$owner=self::owner($db,$m['assigned_to']);
            $s=$db->prepare('INSERT INTO leads (name,email,phone,company,service,message,source,status,priority,assigned_to,follow_up) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([...array_values($v),$source,...array_values($m)]);$id=(int)$db->lastInsertId();
            self::history($db,$id,$actor,'created','Cadastro manual. Origem: '.self::SOURCES[$source].'. Status inicial: '.self::STATUSES[$m['status']].'. Prioridade: '.self::PRIORITIES[$m['priority']].'. Responsável: '.$owner.'. Retorno: '.self::date($m['follow_up']).'.');
            return $id;
        });
    }
    private static function row(PDO $db,int $id):?array {
        $s=$db->prepare('SELECT l.*,u.name AS owner_name,u.active AS owner_active,u.role AS owner_role FROM leads l LEFT JOIN users u ON u.id=l.assigned_to WHERE l.id=?');$s->execute([$id]);return $s->fetch()?:null;
    }
    public static function find(int $id):?array{return self::row(Database::pdo(),$id);}
    public static function update(int $id,int $revision,array $d):void{
        $v=self::contactData($d);$m=self::management($d);
        Database::write(static function(PDO $db)use($id,$revision,$v,$m):void{
            $actor=self::actor('leads.manage');$old=self::row($db,$id);
            if(!$old)throw new \InvalidArgumentException('Solicitação não encontrada.');
            if((int)$old['revision']!==$revision)throw new \InvalidArgumentException('O registro foi alterado por outra ação. Recarregue e confira as mudanças antes de salvar.');
            $owner=self::owner($db,$m['assigned_to'],$old['assigned_to']===null?null:(int)$old['assigned_to']);
            $changed=[];
            foreach(self::FIELDS as $k=>$label)if($v[$k]!==$old[$k])$changed[]=$label;
            $statusChanged=$m['status']!==$old['status'];$priorityChanged=$m['priority']!==$old['priority'];
            $ownerChanged=(string)$m['assigned_to']!==(string)$old['assigned_to'];
            $dueChanged=$m['follow_up']!==$old['follow_up'];
            if(!$changed&&!$statusChanged&&!$priorityChanged&&!$ownerChanged&&!$dueChanged)return;
            $s=$db->prepare('UPDATE leads SET name=?,email=?,phone=?,company=?,service=?,message=?,status=?,priority=?,assigned_to=?,follow_up=?,revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?');
            $s->execute([...array_values($v),...array_values($m),$id]);
            if($changed)self::history($db,$id,$actor,'details','Campos alterados: '.implode(', ',$changed).'.');
            if($statusChanged)self::history($db,$id,$actor,'status',self::STATUSES[$old['status']].' → '.self::STATUSES[$m['status']]);
            if($priorityChanged)self::history($db,$id,$actor,'priority',self::PRIORITIES[$old['priority']].' → '.self::PRIORITIES[$m['priority']]);
            if($ownerChanged)self::history($db,$id,$actor,'assignment',($old['owner_name']??'Sem responsável').' → '.$owner);
            if($dueChanged)self::history($db,$id,$actor,'follow_up',self::date($old['follow_up']).' → '.self::date($m['follow_up']));
        });
    }
    public static function addNote(int $id,array $d):void{
        $type=self::field($d,'event_type',20,true);$note=self::field($d,'description',3000,true,true);
        if(!isset(self::NOTES[$type]))throw new \InvalidArgumentException('Tipo de interação inválido.');
        Database::write(static function(PDO $db)use($id,$type,$note):void{
            $actor=self::actor('leads.manage');
            if(!self::row($db,$id))throw new \InvalidArgumentException('Solicitação não encontrada.');
            self::history($db,$id,$actor,$type,$note);
            $s=$db->prepare('UPDATE leads SET revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?');$s->execute([$id]);
        });
    }
    public static function delete(int $id,int $revision):void{
        Database::write(static function(PDO $db)use($id,$revision):void{
            self::actor('leads.delete');$old=self::row($db,$id);
            if(!$old||(int)$old['revision']!==$revision)throw new \InvalidArgumentException('Registro inexistente ou alterado. Recarregue a página.');
            $guard=$db->prepare('SELECT id FROM proposals WHERE lead_id=? LIMIT 1');$guard->execute([$id]);
            if($guard->fetchColumn()!==false)throw new \InvalidArgumentException('Este lead possui propostas comerciais vinculadas. A exclusão foi bloqueada para preservar o histórico.');
            $guard=$db->prepare('SELECT client_id FROM client_leads WHERE lead_id=?');$guard->execute([$id]);
            if($guard->fetchColumn()!==false)throw new \InvalidArgumentException('Lead vinculado a um cliente. A exclusão foi bloqueada para preservar o histórico.');
            $s=$db->prepare('DELETE FROM leads WHERE id=?');$s->execute([$id]);
        });
    }
    public static function timeline(int $id,int $page=1):array{
        $db=Database::pdo();$s=$db->prepare('SELECT COUNT(*) FROM lead_history WHERE lead_id=?');$s->execute([$id]);$total=(int)$s->fetchColumn();
        $pages=max(1,(int)ceil($total/20));$page=max(1,min($page,$pages));$offset=($page-1)*20;
        $s=$db->prepare('SELECT * FROM lead_history WHERE lead_id=? ORDER BY id DESC LIMIT 20 OFFSET '.$offset);$s->execute([$id]);
        return ['items'=>$s->fetchAll(),'page'=>$page,'pages'=>$pages,'total'=>$total];
    }
    public static function summary():array{
        $out=array_fill_keys(array_keys(self::STATUSES),0);$db=Database::pdo();
        foreach($db->query('SELECT status,COUNT(*) AS total FROM leads GROUP BY status')->fetchAll() as $r)$out[$r['status']]=(int)$r['total'];
        $s=$db->prepare("SELECT COUNT(*) FROM leads WHERE status NOT IN ('won','lost') AND follow_up<=?");$s->execute([self::today()]);
        return ['statuses'=>$out,'total'=>array_sum($out),'due'=>(int)$s->fetchColumn()];
    }
    public static function listing(array $filters,int $page):array{
        $parts=[];$args=[];
        if($filters['q']!==''){
            $q=$filters['q'];$like='%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
            $columns=['l.name','l.email','l.phone','l.company','l.service'];
            $search=array_map(static fn($c)=>"$c LIKE ? ESCAPE '!'", $columns);
            foreach($columns as $c)$args[]=$like;
            if(preg_match('/^(?:PM-)?0*([1-9][0-9]{0,17})$/iD',$q,$match)){$search[]='l.id=?';$args[]=$match[1];}
            $parts[]='('.implode(' OR ',$search).')';
        }
        foreach(['status','source','priority'] as $k)if($filters[$k]!==''){$parts[]="l.$k=?";$args[]=$filters[$k];}
        if($filters['owner']==='none')$parts[]='l.assigned_to IS NULL';
        elseif($filters['owner']!==''){$parts[]='l.assigned_to=?';$args[]=$filters['owner'];}
        if($filters['return']!==''){
            $parts[]="l.status NOT IN ('won','lost')";
            $op=['due'=>'<=','today'=>'=','overdue'=>'<','future'=>'>'][$filters['return']];
            $parts[]="l.follow_up $op ?";$args[]=self::today();
        }
        $where=$parts?' WHERE '.implode(' AND ',$parts):'';$db=Database::pdo();
        $s=$db->prepare('SELECT COUNT(*) FROM leads l'.$where);$s->execute($args);$total=(int)$s->fetchColumn();
        $pages=max(1,(int)ceil($total/15));$page=max(1,min($page,$pages));$offset=($page-1)*15;
        $s=$db->prepare('SELECT l.*,u.name AS owner_name,u.active AS owner_active,u.role AS owner_role FROM leads l LEFT JOIN users u ON u.id=l.assigned_to'.$where.' ORDER BY l.created_at DESC,l.id DESC LIMIT 15 OFFSET '.$offset);$s->execute($args);
        return ['items'=>$s->fetchAll(),'total'=>$total,'pages'=>$pages,'page'=>$page];
    }
}
