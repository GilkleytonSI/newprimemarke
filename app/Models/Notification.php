<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\{Database,Permissions};
use PDO;

/**
 * Inbox projected from the authoritative module records.
 * No copied confidential payloads, no cron required. Only reads/preferences persist.
 * The owner, module gates and portal visibility are rechecked on every request.
 */
final class Notification {
    public const MODULES=[
        'leads'=>['Leads','leads.manage'],
        'proposals'=>['Propostas','proposals.manage'],
        'commercial'=>['Catálogo comercial','commercial.manage'],
        'clients'=>['Clientes','clients.manage'],
        'contracts'=>['Contratos','contracts.manage'],
        'work'=>['Projetos e entregas','work.manage'],
        'agenda'=>['Agenda','agenda.manage'],
        'services'=>['Serviços e renovações','services.manage'],
        'portal'=>['Portal do Cliente','portal.manage'],
        'support'=>['Solicitações','support.manage'],
        'receivables'=>['Contas a receber','finance.manage'],
        'payables'=>['Contas a pagar','finance.manage'],
        'testimonials'=>['Avaliações','testimonials.manage'],
        'articles'=>['Artigos','content.read'],
        'portfolio'=>['Portfólio','content.read'],
        'categories'=>['Categorias','categories.manage'],
        'media'=>['Biblioteca de mídia','media.read'],
        'settings'=>['Configurações','settings.manage'],
        'users'=>['Usuários','users.manage'],
    ];
    public const PRIORITIES=['high'=>'Alta','normal'=>'Normal','low'=>'Baixa'];
    private const PORTAL_MODULES=['contracts','work','agenda','services','support','receivables','testimonials'];
    private const PER_SOURCE=250;
    private string $audience;
    private int $owner;
    private array $modules=[];
    private array $preferences=[];
    private array $items=[];
    private string $today;
    private string $since;
    private string $start;
    private ?array $inbox=null;

    public function __construct(bool $portal,array $account){
        $this->audience=$portal?'portal':'admin';
        $this->owner=(int)($portal?$account['client_id']:$account['id']);
        foreach(self::MODULES as $key=>$module){
            if($portal?in_array($key,self::PORTAL_MODULES,true):Permissions::allows((string)$account['role'],$module[1]))$this->modules[$key]=$module[0];
        }
        $this->today=Lead::today();
        $this->since=gmdate('Y-m-d H:i:s',time()-90*86400);
        $this->start=(string)(Database::pdo()->query("SELECT applied_at FROM schema_migrations WHERE version='19'")->fetchColumn()?:$this->since);
        $s=Database::pdo()->prepare('SELECT module_key,enabled FROM notification_preferences WHERE audience=? AND owner_id=?');
        $s->execute([$this->audience,$this->owner]);
        $stored=$s->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach($this->modules as $key=>$label)$this->preferences[$key]=!isset($stored[$key])||(bool)$stored[$key];
    }
    public function modules():array{return $this->modules;}
    public function preferences():array{return $this->preferences;}
    private function enabled(string $module):bool{return !empty($this->preferences[$module]);}
    private function add(string $module,string $kind,array $r,string $title,string $path,string $priority='normal',bool $due=false):void{
        $stamp=(string)$r['stamp'];
        $id=(string)$r['rid'];
        $target=(string)($r['target']??$id);
        $label=trim((string)($r['label']??''));
        $detail=$label===''?'':$label;
        if($due){
            $date=substr($stamp,0,10);
            $late=$date<$this->today;
            $priority=$late||$date===$this->today?'high':$priority;
            $kind.=$late?':overdue':($date===$this->today?':today':':upcoming');
            $title.= $module==='services'?($late?' em atraso':($date===$this->today?' hoje':' próxima')):($module==='agenda'?($late?' em atraso':($date===$this->today?' hoje':' em breve')):($late?' em atraso':($date===$this->today?' vence hoje':' próximo do vencimento')));
            // The view presents the due date once.
        }
        if(!empty($r['urgent']))$priority='high';
        $event=hash('sha256',implode('|',[$module,$kind,$id,$stamp,(string)($r['version']??'')]));
        // Path and query parameter are server-defined; never accept a navigation target from POST.
        $link=$path.(str_contains($path,'?id=')?rawurlencode($target):'');
        $this->items[$event]=['key'=>$event,'module'=>$module,'title'=>$title,'detail'=>$detail,'path'=>$link,'priority'=>$priority,'date'=>$stamp,'due'=>$due,'read'=>false];
    }
    private function source(string $module,string $kind,string $sql,array $args,string $title,string $path,string $priority='normal',bool $due=false,?callable $titleFor=null):void{
        if(!$this->enabled($module))return;
        $s=Database::pdo()->prepare($sql.' LIMIT '.self::PER_SOURCE);
        $s->execute($args);
        while($r=$s->fetch())$this->add($module,$kind,$r,$titleFor?$titleFor($r):$title,$path,$priority,$due);
    }
    private function horizon(int $days):string{return (new \DateTimeImmutable($this->today))->modify('+'.$days.' days')->format('Y-m-d');}
    private function adminSources():void{
        $since=$this->since;$soon=$this->horizon(7);
        $this->source('leads','new',"SELECT id rid,created_at stamp,name label,CASE WHEN priority='high' THEN 1 ELSE 0 END urgent FROM leads WHERE created_at>=? ORDER BY created_at DESC,id DESC",[$since],'Novo lead cadastrado','admin/lead?id=');
        $this->source('leads','activity',"SELECT h.id rid,h.created_at stamp,l.name label,l.id target,h.event_type state FROM lead_history h JOIN leads l ON l.id=h.lead_id WHERE h.created_at>=? AND h.event_type IN ('status','assignment','follow_up') ORDER BY h.created_at DESC,h.id DESC",[$since],'Lead atualizado','admin/lead?id=');
        $this->source('leads','followup',"SELECT id rid,follow_up stamp,name label FROM leads WHERE follow_up<=? AND status NOT IN ('won','lost') ORDER BY follow_up,id",[$soon],'Retorno comercial','admin/lead?id=','normal',true);
        $this->source('proposals','event',"SELECT h.id rid,h.created_at stamp,p.title label,p.id target,h.event_type state,CASE WHEN h.event_type IN ('accepted','rejected') THEN 1 ELSE 0 END urgent FROM proposal_history h JOIN proposals p ON p.id=h.proposal_id WHERE h.created_at>=? AND h.event_type IN ('created','sent','accepted','rejected','cancelled') ORDER BY h.created_at DESC,h.id DESC",[$since],'Proposta atualizada','admin/proposta?id=','normal',false,static fn($r)=>['created'=>'Nova proposta','sent'=>'Proposta enviada','accepted'=>'Proposta aceita','rejected'=>'Proposta recusada','cancelled'=>'Proposta cancelada'][$r['state']]??'Proposta atualizada');
        $this->source('proposals','deadline',"SELECT id rid,valid_until stamp,title label FROM proposals WHERE status='sent' AND valid_until<=? ORDER BY valid_until,id",[$soon],'Proposta','admin/proposta?id=','normal',true);
        $this->source('commercial','catalog_update','SELECT h.id rid,h.created_at stamp,i.title label,i.id target FROM commercial_catalog_history h JOIN commercial_catalog i ON i.id=h.catalog_id WHERE h.created_at>=? ORDER BY h.created_at DESC,h.id DESC',[$since],'Catálogo comercial atualizado','admin/catalogo-comercial/item?id=');
        $this->source('clients','history',"SELECT h.id rid,h.created_at stamp,c.name label,c.id target,CASE WHEN h.description='Cliente cadastrado.' THEN 1 ELSE 0 END is_new FROM client_history h JOIN clients c ON c.id=h.client_id WHERE h.created_at>=? ORDER BY h.created_at DESC,h.id DESC",[$since],'Cadastro de cliente atualizado','admin/cliente?id=','normal',false,static fn($r)=>$r['is_new']?'Novo cliente cadastrado':'Cadastro de cliente atualizado' );
        $this->source('contracts','history','SELECT h.id rid,h.created_at stamp,c.title label,c.id target FROM contract_history h JOIN contracts c ON c.id=h.contract_id WHERE h.created_at>=? ORDER BY h.created_at DESC,h.id DESC',[$since],'Contrato atualizado','admin/contrato?id=');
        $this->source('contracts','deadline',"SELECT id rid,end_date stamp,title label FROM contracts WHERE status='active' AND end_date<=? ORDER BY end_date,id",[$this->horizon(30)],'Contrato','admin/contrato?id=','normal',true);
        $this->source('work','history','SELECT h.id rid,h.created_at stamp,p.title label,p.id target FROM work_history h JOIN work_projects p ON p.id=h.project_id WHERE h.created_at>=? ORDER BY h.created_at DESC,h.id DESC',[$since],'Movimentação de projeto','admin/projeto-operacional?id=');
        $this->source('work','deadline',"SELECT id rid,due_date stamp,title label FROM work_projects WHERE status IN ('planned','in_progress','paused') AND due_date<=? ORDER BY due_date,id",[$soon],'Projeto','admin/projeto-operacional?id=','normal',true);
        $this->source('work','task',"SELECT t.id rid,t.due_date stamp,t.title label,p.id target FROM work_tasks t JOIN work_stages s ON s.id=t.stage_id JOIN work_projects p ON p.id=s.project_id WHERE p.status IN ('planned','in_progress','paused') AND t.status IN ('pending','in_progress') AND t.due_date<=? ORDER BY t.due_date,t.id",[$soon],'Tarefa','admin/projeto-operacional?id=','normal',true);
        $this->source('work','delivery',"SELECT d.id rid,d.due_date stamp,d.title label,p.id target FROM work_deliveries d JOIN work_projects p ON p.id=d.project_id WHERE p.status IN ('planned','in_progress','paused') AND d.status IN ('pending','review','changes') AND d.due_date<=? ORDER BY d.due_date,d.id",[$soon],'Entrega','admin/projeto-operacional?id=','normal',true);
        $this->source('work','decision',"SELECT ps.version_id rid,ps.decision_at stamp,d.title label,p.id target,ps.status state FROM portal_shares ps JOIN work_delivery_versions v ON v.id=ps.version_id JOIN work_deliveries d ON d.id=v.delivery_id JOIN work_projects p ON p.id=d.project_id WHERE ps.decision_at>=? AND ps.status IN ('approved','changes') ORDER BY ps.decision_at DESC,ps.version_id DESC",[$since],'Decisão do cliente','admin/projeto-operacional?id=','high',false,static fn($r)=>$r['state']==='approved'?'Entrega aprovada pelo cliente':'Cliente solicitou ajustes');
        $this->source('portal','visibility','SELECT pp.project_id rid,pp.updated_at stamp,p.title label FROM portal_projects pp JOIN work_projects p ON p.id=pp.project_id WHERE pp.updated_at>=? ORDER BY pp.updated_at DESC,pp.project_id DESC',[$since],'Visibilidade de projeto atualizada','admin/projeto-operacional?id=');
        $this->source('portal','account','SELECT pa.client_id rid,pa.updated_at stamp,c.name label,pa.session_version version FROM portal_accounts pa JOIN clients c ON c.id=pa.client_id WHERE pa.updated_at>=? ORDER BY pa.updated_at DESC,pa.client_id DESC',[$since],'Conta do portal atualizada','admin/cliente?id=','low');
        $this->source('support','client_message',"SELECT m.id rid,m.created_at stamp,s.subject label,s.id target,CASE WHEN s.priority IN ('high','urgent') THEN 1 ELSE 0 END urgent FROM support_messages m JOIN support_tickets s ON s.id=m.ticket_id WHERE m.side='client' AND m.kind IN ('message','event') AND m.created_at>=? ORDER BY m.created_at DESC,m.id DESC",[$since],'Nova interação do cliente','admin/solicitacao?id=');
        $this->source('support','deadline',"SELECT id rid,due_date stamp,subject label FROM support_tickets WHERE status NOT IN ('resolved','closed') AND due_date<=? ORDER BY due_date,id",[$soon],'Solicitação','admin/solicitacao?id=','normal',true);
        $this->financeSources(false);
        $this->source('payables','created','SELECT id rid,created_at stamp,description label FROM finance_expense_plans WHERE created_at>=? ORDER BY created_at DESC,id DESC',[$since],'Nova despesa cadastrada','admin/financeiro/despesas');
        $this->source('payables','deadline',"SELECT r.id rid,r.due_date stamp,f.description label FROM finance_payables r JOIN finance_expense_plans f ON f.id=r.plan_id WHERE r.cancelled=0 AND r.due_date<=? AND r.amount_cents>COALESCE((SELECT SUM(x.amount_cents) FROM finance_expense_payments x WHERE x.payable_id=r.id AND x.reversed_at IS NULL),0) ORDER BY r.due_date,r.id",[$soon],'Conta a pagar','admin/financeiro/despesa?id=','normal',true);
        $this->source('payables','paid','SELECT x.id rid,x.created_at stamp,f.description label,r.id target FROM finance_expense_payments x JOIN finance_payables r ON r.id=x.payable_id JOIN finance_expense_plans f ON f.id=r.plan_id WHERE x.created_at>=? AND x.reversed_at IS NULL ORDER BY x.created_at DESC,x.id DESC',[$since],'Pagamento de despesa registrado','admin/financeiro/despesa?id=');
        $this->source('payables','reversed','SELECT x.id rid,x.reversed_at stamp,f.description label,r.id target FROM finance_expense_payments x JOIN finance_payables r ON r.id=x.payable_id JOIN finance_expense_plans f ON f.id=r.plan_id WHERE x.reversed_at>=? ORDER BY x.reversed_at DESC,x.id DESC',[$since],'Pagamento de despesa estornado','admin/financeiro/despesa?id=','high');
        $this->source('testimonials','pending',"SELECT id rid,updated_at stamp,public_name label,revision version FROM client_testimonials WHERE status='pending' ORDER BY updated_at DESC,id DESC",[],'Avaliação aguardando moderação','admin/avaliacoes','high');
        $this->source('articles','updated','SELECT id rid,updated_at stamp,title label FROM articles WHERE SUBSTR(updated_at,1,10)>=? ORDER BY updated_at DESC,id DESC',[substr($since,0,10)],'Artigo atualizado','admin/artigo?id=','low');
        $this->source('portfolio','draft',"SELECT id rid,? stamp,title label FROM projects WHERE published=0 ORDER BY sort_order,id",[$this->start],'Portfólio: projeto não publicado','admin/projeto?id=','low');
        $this->source('categories','updated','SELECT id rid,updated_at stamp,name label FROM categories WHERE updated_at>=? ORDER BY updated_at DESC,id DESC',[$since],'Categoria atualizada','admin/categorias','low');
        $this->source('media','uploaded','SELECT id rid,created_at stamp,title label FROM media WHERE created_at>=? ORDER BY created_at DESC,id DESC',[$since],'Nova mídia cadastrada','admin/midias','low');
        $this->source('settings','updated','SELECT MIN(setting_key) rid,updated_at stamp FROM site_settings WHERE updated_at>=? GROUP BY updated_at ORDER BY updated_at DESC',[$since],'Configuração do site atualizada','admin/configuracoes','low');
        $this->source('users','updated','SELECT id rid,updated_at stamp,name label FROM users WHERE updated_at>=? ORDER BY updated_at DESC,id DESC',[$since],'Usuário administrativo atualizado','admin/usuario?id=','low');
    }
    private function financeSources(bool $portal):void{
        $p=$portal?'portal':'admin';
        $scope=$portal?' AND t.client_id=?':'';
        $args=fn($date)=>$portal?[$date,$this->owner]:[$date];
        $joins=' FROM finance_receivables r JOIN finance_plans f ON f.id=r.plan_id JOIN contracts t ON t.id=f.contract_id ';
        $this->source('receivables','created','SELECT r.id rid,r.created_at stamp,r.description label'.$joins.'WHERE r.created_at>=? AND r.cancelled=0'.$scope.' ORDER BY r.created_at DESC,r.id DESC',$args($this->since),'Nova cobrança',$p.'/financeiro/cobranca?id=');
        $this->source('receivables','deadline','SELECT r.id rid,r.due_date stamp,r.description label'.$joins.'WHERE r.cancelled=0 AND r.due_date<=?'.$scope.' AND r.amount_cents>COALESCE((SELECT SUM(x.amount_cents) FROM finance_payments x WHERE x.receivable_id=r.id AND x.reversed_at IS NULL),0) ORDER BY r.due_date,r.id',$args($this->horizon(7)),'Cobrança',$p.'/financeiro/cobranca?id=','normal',true);
        foreach(['created_at'=>'paid','reversed_at'=>'reversed'] as $date=>$kind){
            $this->source('receivables',$kind,"SELECT x.id rid,x.$date stamp,r.description label,r.id target".$joins."JOIN finance_payments x ON x.receivable_id=r.id WHERE x.$date>=?".$scope.($kind==='paid'?' AND x.reversed_at IS NULL':'')." ORDER BY x.$date DESC,x.id DESC",$args($this->since),$kind==='paid'?'Recebimento registrado':'Recebimento estornado',$p.'/financeiro/cobranca?id=',$kind==='paid'?'normal':'high');
        }
    }
    private function portalSources():void{
        $cid=$this->owner;$since=$this->since;$soon=$this->horizon(7);
        $project=' FROM work_projects p JOIN contracts t ON t.id=p.contract_id JOIN portal_projects pp ON pp.project_id=p.id ';
        $this->source('work','visible','SELECT p.id rid,pp.updated_at stamp,p.title label'.$project.'WHERE t.client_id=? AND pp.visible=1 AND pp.updated_at>=? ORDER BY pp.updated_at DESC,p.id DESC',[$cid,$since],'Acompanhamento de projeto disponível','portal/projeto?id=');
        $this->source('work','deadline',"SELECT p.id rid,p.due_date stamp,p.title label".$project."WHERE t.client_id=? AND pp.visible=1 AND p.status IN ('planned','in_progress','paused') AND p.due_date<=? ORDER BY p.due_date,p.id",[$cid,$soon],'Projeto','portal/projeto?id=','normal',true);
        $this->source('work','completed',"SELECT p.id rid,p.closed_at stamp,p.title label".$project."WHERE t.client_id=? AND pp.visible=1 AND p.status='completed' AND p.closed_at>=? ORDER BY p.closed_at DESC,p.id DESC",[$cid,$since],'Projeto concluído','portal/projeto?id=');
        $this->source('contracts','deadline',"SELECT t.id rid,t.end_date stamp,t.title label,p.id target".$project."WHERE t.client_id=? AND pp.visible=1 AND t.status='active' AND t.end_date<=? ORDER BY t.end_date,t.id",[$cid,$this->horizon(30)],'Contrato','portal/projeto?id=','normal',true);
        $shares=$project.'JOIN work_deliveries d ON d.project_id=p.id JOIN work_delivery_versions v ON v.delivery_id=d.id JOIN portal_shares ps ON ps.version_id=v.id ';
        $review="(ps.status='review' AND d.status='review' AND p.status IN ('planned','in_progress','paused') AND v.version_no=(SELECT MAX(v2.version_no) FROM work_delivery_versions v2 WHERE v2.delivery_id=d.id))";
        $this->source('work','release',"SELECT ps.version_id rid,ps.released_at stamp,d.title label,p.id target,CASE WHEN ".$review." THEN 1 ELSE 0 END urgent".$shares."WHERE t.client_id=? AND pp.visible=1 AND ps.visible=1 AND (ps.released_at>=? OR ".$review.") ORDER BY urgent DESC,ps.released_at DESC,ps.version_id DESC",[$cid,$since],'Entrega disponibilizada','portal/projeto?id=','normal',false,static fn($r)=>$r['urgent']?'Entrega aguardando sua aprovação':'Entrega disponibilizada');
        $this->source('support','reply',"SELECT m.id rid,m.created_at stamp,s.subject label,s.id target FROM support_messages m JOIN support_tickets s ON s.id=m.ticket_id LEFT JOIN portal_projects pp ON pp.project_id=s.project_id WHERE s.client_id=? AND (s.project_id IS NULL OR pp.visible=1) AND m.side='staff' AND m.kind='message' AND m.created_at>=? ORDER BY m.created_at DESC,m.id DESC",[$cid,$since],'Nova resposta da equipe','portal/solicitacao?id=');
        $this->source('support','status',"SELECT m.id rid,m.created_at stamp,s.subject label,s.id target FROM support_messages m JOIN support_tickets s ON s.id=m.ticket_id LEFT JOIN portal_projects pp ON pp.project_id=s.project_id WHERE s.client_id=? AND (s.project_id IS NULL OR pp.visible=1) AND m.side='staff' AND m.kind='event' AND m.created_at>=? ORDER BY m.created_at DESC,m.id DESC",[$cid,$since],'Solicitação atualizada','portal/solicitacao?id=');
        $this->financeSources(true);
        $this->source('testimonials','moderation',"SELECT id rid,moderated_at stamp,revision version,status state FROM client_testimonials WHERE client_id=? AND status IN ('published','hidden') AND moderated_at>=? ORDER BY moderated_at DESC,id DESC",[$cid,$since],'Avaliação moderada','portal/avaliacao','normal',false,static fn($r)=>$r['state']==='published'?'Sua avaliação foi publicada':'Situação da sua avaliação atualizada');
    }
    public function all():array{
        if($this->inbox!==null)return $this->inbox;
        if($this->audience==='portal')$this->portalSources();else $this->adminSources();
        if($this->enabled('services')){
            $portal=$this->audience==='portal';
            [$sql,$args]=RecurringService::reminderQuery($portal?$this->owner:null,$this->horizon(30));
            $this->source('services','renewal',$sql,$args,'Renovação de serviço',($portal?'portal':'admin').'/servico?id=','normal',true);
        }
        if($this->enabled('agenda')){
            $portal=$this->audience==='portal';
            [$sql,$args]=Agenda::reminderQuery($portal?$this->owner:null,$this->today);
            $this->source('agenda','reminder',$sql,$args,'Compromisso',($portal?'portal':'admin').'/agenda/evento?id=','normal',true);
        }
        $keys=array_keys($this->items);
        foreach(array_chunk($keys,200) as $chunk){
            $sql='SELECT event_key FROM notification_reads WHERE audience=? AND owner_id=? AND event_key IN ('.implode(',',array_fill(0,count($chunk),'?')).')';
            $s=Database::pdo()->prepare($sql);$s->execute(array_merge([$this->audience,$this->owner],$chunk));
            foreach($s->fetchAll(PDO::FETCH_COLUMN) as $key)if(isset($this->items[$key]))$this->items[$key]['read']=true;
        }
        $rows=array_values($this->items);
        usort($rows,static function(array $a,array $b):int{
            $rank=['high'=>0,'normal'=>1,'low'=>2];
            return ($a['read']<=>$b['read'])?:($rank[$a['priority']]<=>$rank[$b['priority']])?:strcmp($b['date'],$a['date'])?:strcmp($a['key'],$b['key']);
        });
        return $this->inbox=$rows;
    }
    public function unread():int{return count(array_filter($this->all(),static fn($e)=>!$e['read']));}
    public function find(string $key):?array{
        $this->all();return $this->items[$key]??null;
    }
    private function saveReads(array $keys):void{
        if(!$keys)return;
        Database::write(function(PDO $db)use($keys):void{
            foreach(array_chunk($keys,200) as $chunk){
                $sql='INSERT INTO notification_reads(audience,owner_id,event_key) VALUES '.implode(',',array_fill(0,count($chunk),'(?,?,?)')).' ON DUPLICATE KEY UPDATE read_at=read_at';
                $args=[];foreach($chunk as $key)array_push($args,$this->audience,$this->owner,$key);
                $db->prepare($sql)->execute($args);
            }
        });
    }
    public function mark(string $key,bool $read):bool{
        if(!$this->find($key))return false;
        if($read)$this->saveReads([$key]);
        else{$s=Database::pdo()->prepare('DELETE FROM notification_reads WHERE audience=? AND owner_id=? AND event_key=?');$s->execute([$this->audience,$this->owner,$key]);}
        return true;
    }
    public function markAll():void{$this->saveReads(array_column(array_filter($this->all(),static fn($e)=>!$e['read']),'key'));}
    public function savePreferences(array $enabled):void{
        Database::write(function(PDO $db)use($enabled):void{
            $s=$db->prepare('INSERT INTO notification_preferences(audience,owner_id,module_key,enabled) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled)');
            foreach($this->modules as $key=>$label)$s->execute([$this->audience,$this->owner,$key,(int)in_array($key,$enabled,true)]);
        });
    }
}
