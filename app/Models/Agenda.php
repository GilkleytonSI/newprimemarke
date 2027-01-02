<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;
use PDO;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class Agenda {
    public const KINDS=['meeting'=>'Reunião','presentation'=>'Apresentação','followup'=>'Retorno comercial','delivery'=>'Entrega','task'=>'Tarefa','internal'=>'Compromisso interno','other'=>'Outros'];
    public const STATUSES=['scheduled'=>'Agendado','confirmed'=>'Confirmado','completed'=>'Concluído','cancelled'=>'Cancelado'];
    public const PRIORITIES=['low'=>'Baixa','normal'=>'Normal','high'=>'Alta'];
    public const RELATIONS=['lead'=>'Lead','client'=>'Cliente','proposal'=>'Proposta','contract'=>'Contrato','project'=>'Projeto','support'=>'Solicitação'];
    public const REMINDERS=[0=>'No dia',1=>'1 dia antes',3=>'3 dias antes',7=>'7 dias antes'];
    public const SOURCES=['manual'=>'Compromissos','lead'=>'Retornos de leads','proposal'=>'Validade de propostas','contract'=>'Vencimentos de contratos','project'=>'Prazos de projetos','task'=>'Prazos de tarefas','delivery'=>'Prazos de entregas','support'=>'Solicitações','receivable'=>'Contas a receber','payable'=>'Contas a pagar','service'=>'Renovações de serviços'];
    public static function tz():DateTimeZone{return new DateTimeZone('America/Fortaleza');}
    public static function now():DateTimeImmutable{return new DateTimeImmutable('now',self::tz());}
    public static function month(string $v):DateTimeImmutable{
        if(!preg_match('/^(20[0-9]{2}|2100)-(0[1-9]|1[0-2])$/D',$v))$v=self::now()->format('Y-m');
        return new DateTimeImmutable($v.'-01',self::tz());
    }
    public static function date(string $v):?DateTimeImmutable{
        if(!preg_match('/^(20[0-9]{2}|2100)-[0-9]{2}-[0-9]{2}$/D',$v))return null;
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v,self::tz());return $d&&$d->format('Y-m-d')===$v?$d:null;
    }
    private static function datetime(string $v):DateTimeImmutable{
        $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$v,self::tz());
        if(!$d||$d->format('Y-m-d\TH:i')!==$v||!self::date(substr($v,0,10)))throw new InvalidArgumentException('Informe uma data e horário válidos (2000 a 2100).');
        return $d;
    }
    public static function id(string $v):int{
        if(!preg_match('/^[1-9][0-9]{0,17}$/D',$v))return 0;
        return (int)$v;
    }
    private static function rows(string $sql,array $args=[]):array{
        $s=Database::pdo()->prepare($sql);$s->execute($args);return $s->fetchAll();
    }
    public static function users():array{return self::rows("SELECT id,name,active FROM users WHERE role IN ('admin','superadmin') ORDER BY name,id");}
    // Only fixed, server-controlled relation queries are allowed.
    private const REF_SQL=[
        'lead'=>"SELECT l.id,l.name label,NULL client_id,0 shareable FROM leads l",
        'client'=>"SELECT c.id,c.name label,c.id client_id,CASE WHEN c.status='active' THEN 1 ELSE 0 END shareable FROM clients c",
        'proposal'=>"SELECT p.id,p.title label,NULL client_id,0 shareable FROM proposals p",
        'contract'=>"SELECT c.id,c.title label,c.client_id,CASE WHEN EXISTS(SELECT 1 FROM work_projects w JOIN portal_projects pp ON pp.project_id=w.id WHERE w.contract_id=c.id AND pp.visible=1) THEN 1 ELSE 0 END shareable FROM contracts c",
        'project'=>"SELECT w.id,w.title label,c.client_id,COALESCE(pp.visible,0) shareable FROM work_projects w JOIN contracts c ON c.id=w.contract_id LEFT JOIN portal_projects pp ON pp.project_id=w.id",
        'support'=>"SELECT t.id,t.subject label,t.client_id,CASE WHEN t.project_id IS NULL OR pp.visible=1 THEN 1 ELSE 0 END shareable FROM support_tickets t LEFT JOIN portal_projects pp ON pp.project_id=t.project_id",
    ];
    public static function refs(string $type,string $q='',int $id=0):array{
        if(!isset(self::REF_SQL[$type]))return [];
        $sql='SELECT r.* FROM ('.self::REF_SQL[$type].') r';
        if($id)return self::rows($sql.' WHERE r.id=?',[$id]);
        return self::rows($sql.($q!==''?" WHERE r.label LIKE ? ESCAPE '!' OR r.id=?":'').' ORDER BY r.id DESC LIMIT 100',$q!==''?[Client::like($q),self::id($q)]:[]);
    }
    public static function reference(string $value):array{
        if($value==='')return ['type'=>'none','id'=>null,'client_id'=>null,'shareable'=>0,'label'=>''];
        $parts=explode(':',$value,2);$type=$parts[0];$id=self::id($parts[1]??'');
        if(!$id||!isset(self::REF_SQL[$type])||!($row=self::refs($type,'',$id)))throw new InvalidArgumentException('O vínculo selecionado não existe. Escolha outro registro.');
        return ['type'=>$type]+$row[0];
    }
    // Portal selection never returns internal title, notes, assignment or relation identifier.
    // Recheck live ownership/visibility even if a related record changed after publication.
    public const PORTAL_SCOPE="e.portal_visible=1 AND e.client_id=? AND EXISTS(SELECT 1 FROM clients cl WHERE cl.id=e.client_id AND cl.status='active') AND (
        (e.relation_type='client' AND e.relation_id=e.client_id)
        OR (e.relation_type='contract' AND EXISTS(SELECT 1 FROM contracts c JOIN work_projects w ON w.contract_id=c.id JOIN portal_projects pp ON pp.project_id=w.id WHERE c.id=e.relation_id AND c.client_id=e.client_id AND pp.visible=1))
        OR (e.relation_type='project' AND EXISTS(SELECT 1 FROM work_projects w JOIN contracts c ON c.id=w.contract_id JOIN portal_projects pp ON pp.project_id=w.id WHERE w.id=e.relation_id AND c.client_id=e.client_id AND pp.visible=1))
        OR (e.relation_type='support' AND EXISTS(SELECT 1 FROM support_tickets t LEFT JOIN portal_projects pp ON pp.project_id=t.project_id WHERE t.id=e.relation_id AND t.client_id=e.client_id AND (t.project_id IS NULL OR pp.visible=1)))
    )";
    private const PUBLIC_FIELDS='e.id,e.public_title AS title,e.kind,e.priority,e.status,e.starts_at,e.ends_at,e.location,e.meeting_url,e.public_note';
    public static function find(int $id,?int $client=null):?array{
        $sql=$client===null?'SELECT e.* FROM agenda_events e WHERE e.id=?':'SELECT '.self::PUBLIC_FIELDS.' FROM agenda_events e WHERE e.id=? AND '.self::PORTAL_SCOPE;
        $rows=self::rows($sql,$client===null?[$id]:[$id,$client]);return $rows[0]??null;
    }
    public static function history(int $id):array{return self::rows('SELECT actor_name,description,created_at FROM agenda_history WHERE event_id=? ORDER BY id DESC LIMIT 100',[$id]);}
    public static function defaults(string $date='',string $relation=''):array{
        $d=self::date($date)??self::date(self::now()->format('Y-m-d'));
        return ['id'=>0,'revision'=>0,'title'=>'','kind'=>'meeting','priority'=>'normal','status'=>'scheduled','starts_at'=>$d->format('Y-m-d').' 09:00:00','ends_at'=>$d->format('Y-m-d').' 10:00:00','assigned_to'=>null,'relation'=>$relation,'relation_type'=>'none','relation_id'=>null,'location'=>'','meeting_url'=>'','internal_notes'=>'','portal_visible'=>0,'public_title'=>'','public_note'=>'','reminder_days'=>1];
    }
    private static function enum(array $d,string $k,array $choices):string{
        $v=Client::field($d,$k,32,true);if(!isset($choices[$v]))throw new InvalidArgumentException('Opção inválida.');return $v;
    }
    private static function validated(array $d):array{
        $start=self::datetime(Client::field($d,'starts_at',16,true));$end=self::datetime(Client::field($d,'ends_at',16,true));
        if($end<=$start||$end>$start->modify('+7 days'))throw new InvalidArgumentException('O fim deve ser posterior ao início, com duração máxima de 7 dias.');
        $link=Client::field($d,'meeting_url',500);
        if($link!==''){
            $u=parse_url($link);
            if(!filter_var($link,FILTER_VALIDATE_URL)||!is_array($u)||strtolower($u['scheme']??'')!=='https'||empty($u['host'])||isset($u['user'])||isset($u['pass']))throw new InvalidArgumentException('Informe um link HTTPS válido, sem credenciais.');
        }
        $owner=Client::field($d,'assigned_to',18);
        if($owner!==''&&!self::id($owner))throw new InvalidArgumentException('Responsável inválido.');
        $visible=Client::field($d,'portal_visible',1);
        if(!in_array($visible,['','0','1'],true))throw new InvalidArgumentException('Publicação inválida.');
        return ['title'=>Client::field($d,'title',160,true),'kind'=>self::enum($d,'kind',self::KINDS),'priority'=>self::enum($d,'priority',self::PRIORITIES),
            'status'=>self::enum($d,'status',self::STATUSES),'starts_at'=>$start->format('Y-m-d H:i:s'),'ends_at'=>$end->format('Y-m-d H:i:s'),'assigned_to'=>$owner===''?null:self::id($owner),
            'relation'=>Client::field($d,'relation',40),'location'=>Client::field($d,'location',200),'meeting_url'=>$link,'internal_notes'=>Client::field($d,'internal_notes',5000,false,true),
            'portal_visible'=>$visible==='1'?1:0,'public_title'=>Client::field($d,'public_title',160,$visible==='1'),'public_note'=>Client::field($d,'public_note',3000,false,true),'reminder_days'=>(int)self::enum($d,'reminder_days',self::REMINDERS)];
    }
    public static function save(int $id,int $revision,array $d):int{
        $v=self::validated($d);
        return Database::write(static function(PDO $db)use($id,$revision,$v):int{
            $actor=Client::actor('agenda.manage');$old=$id?self::find($id):null;
            if($id&&(!$old||(int)$old['revision']!==$revision))throw new InvalidArgumentException('Registro desatualizado. Abra o compromisso novamente.');
            if($v['assigned_to']!==null){
                $u=self::rows("SELECT id,active FROM users WHERE id=? AND role IN ('admin','superadmin')",[$v['assigned_to']]);
                if(!$u||(!(bool)$u[0]['active']&&(!$old||(int)$old['assigned_to']!==$v['assigned_to'])))throw new InvalidArgumentException('Selecione um responsável ativo.');
            }
            $ref=self::reference($v['relation']);
            if($v['portal_visible']&&(!$ref['client_id']||!$ref['shareable']||!self::rows("SELECT id FROM clients WHERE id=? AND status='active'",[$ref['client_id']])))throw new InvalidArgumentException('Para publicar, vincule a um cliente ativo ou a um projeto, contrato ou solicitação já visível no portal.');
            if($old&&$old['portal_visible']&&$v['portal_visible']&&(string)$old['client_id']!==(string)$ref['client_id'])throw new InvalidArgumentException('Desmarque a publicação e salve antes de compartilhar com outro cliente. Revise o título, mensagem, local e link.');
            unset($v['relation']);$v['relation_type']=$ref['type'];$v['relation_id']=$ref['id'];$v['client_id']=$ref['client_id'];
            $fields=array_keys($v);
            if($old){
                $s=$db->prepare('UPDATE agenda_events SET '.implode(',',array_map(static fn($k)=>$k.'=?',$fields)).',revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?');
                $s->execute([...array_values($v),$id]);
                $changes=[];foreach($v as $k=>$val)if((string)$val!==(string)($old[$k]??''))$changes[]=$k;
                $labels=['title'=>'título','kind'=>'tipo','priority'=>'prioridade','status'=>'situação','starts_at'=>'início','ends_at'=>'fim','assigned_to'=>'responsável','location'=>'local','meeting_url'=>'link','internal_notes'=>'notas internas','portal_visible'=>'publicação','public_title'=>'título público','public_note'=>'mensagem pública','reminder_days'=>'lembrete','relation_type'=>'vínculo','relation_id'=>'vínculo','client_id'=>'cliente'];
                $msg='Compromisso atualizado: '.($changes?implode(', ',array_unique(array_map(static fn($k)=>$labels[$k],$changes))):'sem alteração de dados').'.';
                if($old['status']!==$v['status'])$msg.=' Situação: '.self::STATUSES[$old['status']].' → '.self::STATUSES[$v['status']].'.';
            }else{
                $s=$db->prepare('INSERT INTO agenda_events('.implode(',',$fields).',created_by) VALUES ('.implode(',',array_fill(0,count($fields)+1,'?')).')');$s->execute([...array_values($v),$actor['id']]);$id=(int)$db->lastInsertId();$msg='Compromisso criado.';
            }
            $s=$db->prepare('INSERT INTO agenda_history(event_id,actor_id,actor_name,description) VALUES (?,?,?,?)');$s->execute([$id,$actor['id'],$actor['name'],$msg]);return $id;
        });
    }
    // Read-only projections of authoritative deadlines. No rows copied into agenda.
    public static function deadlineQueries(?int $client):array{
        $portal=$client!==null;$a=$portal?'portal/':'admin/';
        $queries=[
            'service'=>["SELECT s.id,s.title label,s.next_due due_day,s.owner_id owner_id FROM recurring_services s JOIN clients c ON c.id=s.client_id WHERE s.status='active' AND c.status='active'".($portal?' AND s.client_id=? AND s.portal_visible=1':''),$a.'servico?id='],
            'project'=>["SELECT w.id,w.title label,w.due_date due_day,w.owner_id owner_id FROM work_projects w JOIN contracts c ON c.id=w.contract_id LEFT JOIN portal_projects pp ON pp.project_id=w.id WHERE w.status IN ('planned','in_progress','paused')".($portal?' AND c.client_id=? AND pp.visible=1':''),$a.($portal?'projeto':'projeto-operacional').'?id='],
            'support'=>["SELECT t.id,t.subject label,t.due_date due_day,t.assigned_to owner_id FROM support_tickets t LEFT JOIN portal_projects pp ON pp.project_id=t.project_id WHERE t.status NOT IN ('resolved','closed')".($portal?' AND t.client_id=? AND (t.project_id IS NULL OR pp.visible=1)':''),$a.'solicitacao?id='],
            'receivable'=>["SELECT r.id,r.description label,r.due_date due_day,NULL owner_id FROM finance_receivables r JOIN finance_plans f ON f.id=r.plan_id JOIN contracts c ON c.id=f.contract_id WHERE r.cancelled=0 AND r.amount_cents>COALESCE((SELECT SUM(x.amount_cents) FROM finance_payments x WHERE x.receivable_id=r.id AND x.reversed_at IS NULL),0)".($portal?' AND c.client_id=?':''),$a.'financeiro/cobranca?id='],
        ];
        if($portal)$queries+= [
            'contract'=>["SELECT w.id,c.title label,c.end_date due_day,NULL owner_id FROM contracts c JOIN work_projects w ON w.contract_id=c.id JOIN portal_projects pp ON pp.project_id=w.id WHERE c.status='active' AND c.client_id=? AND pp.visible=1",'portal/projeto?id='],
            'delivery'=>["SELECT w.id,d.title label,d.due_date due_day,NULL owner_id FROM work_deliveries d JOIN work_projects w ON w.id=d.project_id JOIN contracts c ON c.id=w.contract_id JOIN portal_projects pp ON pp.project_id=w.id WHERE w.status IN ('planned','in_progress','paused') AND d.status IN ('pending','review','changes') AND c.client_id=? AND pp.visible=1 AND EXISTS(SELECT 1 FROM work_delivery_versions v JOIN portal_shares ps ON ps.version_id=v.id WHERE v.delivery_id=d.id AND ps.visible=1)",'portal/projeto?id='],
        ];
        if(!$portal)$queries+= [
            'lead'=>["SELECT l.id,l.name label,l.follow_up due_day,l.assigned_to owner_id FROM leads l WHERE l.status NOT IN ('won','lost')",'admin/lead?id='],
            'proposal'=>["SELECT p.id,p.title label,p.valid_until due_day,NULL owner_id FROM proposals p WHERE p.status='sent'",'admin/proposta?id='],
            'contract'=>["SELECT c.id,c.title label,c.end_date due_day,NULL owner_id FROM contracts c WHERE c.status='active'",'admin/contrato?id='],
            'task'=>["SELECT p.id,t.title label,t.due_date due_day,t.owner_id owner_id FROM work_tasks t JOIN work_stages s ON s.id=t.stage_id JOIN work_projects p ON p.id=s.project_id WHERE p.status IN ('planned','in_progress','paused') AND t.status IN ('pending','in_progress')",'admin/projeto-operacional?id='],
            'delivery'=>["SELECT p.id,d.title label,d.due_date due_day,p.owner_id owner_id FROM work_deliveries d JOIN work_projects p ON p.id=d.project_id WHERE p.status IN ('planned','in_progress','paused') AND d.status IN ('pending','review','changes')",'admin/projeto-operacional?id='],
            'payable'=>["SELECT r.id,f.description label,r.due_date due_day,NULL owner_id FROM finance_payables r JOIN finance_expense_plans f ON f.id=r.plan_id WHERE r.cancelled=0 AND r.amount_cents>COALESCE((SELECT SUM(x.amount_cents) FROM finance_expense_payments x WHERE x.payable_id=r.id AND x.reversed_at IS NULL),0)",'admin/financeiro/despesa?id='],
        ];
        return $queries;
    }
    public static function monthItems(DateTimeImmutable $month,?int $client,array $filters):array{
        $start=$month->format('Y-m-d');$end=$month->modify('+1 month')->format('Y-m-d');$items=[];$truncated=false;
        $source=$filters['source'];$status=$filters['status'];$priority=$filters['priority'];$kind=$filters['kind'];$owner=$filters['owner'];
        if($source===''||$source==='manual'){
            $where=['e.starts_at<?','e.ends_at>?'];$args=[$end.' 00:00:00',$start.' 00:00:00'];$fields=$client===null?'e.id,e.title,e.kind,e.priority,e.status,e.starts_at,e.ends_at,e.assigned_to,u.name owner_name,e.portal_visible':self::PUBLIC_FIELDS;
            if($client!==null){$where[]=self::PORTAL_SCOPE;$args[]=$client;}
            if($status!==''&&$status!=='deadline'){$where[]='e.status=?';$args[]=$status;}
            if($priority!==''){$where[]='e.priority=?';$args[]=$priority;}
            if($kind!==''){$where[]='e.kind=?';$args[]=$kind;}
            if($owner>0&&$client===null){$where[]='e.assigned_to=?';$args[]=$owner;}
            if($status!=='deadline'){
                $rows=self::rows('SELECT '.$fields.' FROM agenda_events e'.($client===null?' LEFT JOIN users u ON u.id=e.assigned_to':'').' WHERE '.implode(' AND ',$where).' ORDER BY e.starts_at,e.id LIMIT 501',$args);
                $truncated=count($rows)>500;
                foreach(array_slice($rows,0,500) as $r){$r['source']='manual';$r['path']=($client===null?'admin':'portal').'/agenda/evento?id='.$r['id'];$items[]=$r;}
            }
        }
        if(($status===''||$status==='deadline')&&$kind===''&&$priority===''){
            foreach(self::deadlineQueries($client) as $key=>[$query,$path]){
                if($source!==''&&$source!==$key)continue;
                $args=$client===null?[]:[$client];$args[]=$start;$args[]=$end;
                $sql='SELECT d.* FROM ('.$query.') d WHERE d.due_day>=? AND d.due_day<?';
                if($owner>0&&$client===null){$sql.=' AND d.owner_id=?';$args[]=$owner;}
                $rows=self::rows($sql.' ORDER BY d.due_day,d.id LIMIT 501',$args);$truncated=$truncated||count($rows)>500;
                foreach(array_slice($rows,0,500) as $r)$items[]=['id'=>$r['id'],'title'=>$r['label'],'source'=>$key,'kind'=>'','priority'=>'','status'=>'deadline','starts_at'=>$r['due_day'].' 00:00:00','ends_at'=>null,'path'=>$path.$r['id']];
            }
        }
        usort($items,static fn($a,$b)=>[$a['starts_at'],$a['source'],$a['id']]<=>[$b['starts_at'],$b['source'],$b['id']]);
        return ['items'=>$items,'truncated'=>$truncated];
    }
    public static function reminderQuery(?int $client,string $today):array{
        $d=new DateTimeImmutable($today,self::tz());$args=[];
        foreach([0,1,3,7] as $n)$args[]=$d->modify('+'.$n.' days')->format('Y-m-d');
        $sql="SELECT e.id rid,e.starts_at stamp,".($client===null?'e.title':'e.public_title')." label,e.revision version,CASE WHEN e.priority='high' THEN 1 ELSE 0 END urgent FROM agenda_events e WHERE e.status IN ('scheduled','confirmed') AND DATE(e.starts_at)<=CASE e.reminder_days WHEN 0 THEN ? WHEN 1 THEN ? WHEN 3 THEN ? ELSE ? END";
        if($client!==null){$sql.=' AND '.self::PORTAL_SCOPE;$args[]=$client;}
        return [$sql.' ORDER BY e.starts_at,e.id',$args];
    }
}
