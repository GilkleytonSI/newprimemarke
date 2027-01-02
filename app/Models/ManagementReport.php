<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Report definitions, filters and projections are server-controlled; never accept SQL identifiers from GET. */
final class ManagementReport {
 public const PAGE_SIZE=25;
 public const PDF_LIMIT=500;
 public const CSV_LIMIT=10000;
 private static function col(string $key,string $label,string $type='text',int $width=20):array{return compact('key','label','type','width');}
 private static function metric(string $label,string $expr,string $type='number'):array{return compact('label','expr','type');}
 public static function definitions():array{
  $c=[self::class,'col'];$m=[self::class,'metric'];$ref=$c('id','Código','ref',15);$client=$c('party','Cliente','text',28);$title=$c('title','Descrição','text',40);$state=$c('state','Situação','state',21);$due=$c('date_key','Vencimento','date',17);$amount=$c('amount','Valor (R$)','money',19);
  $default=['client'=>false,'search'=>true,'date'=>'','date_type'=>'date','required'=>false,'states'=>[],'facets'=>[],'facet_label'=>'Categoria','metrics'=>[],'prefix'=>'','permission'=>'strategy.manage','order'=>'r.id DESC'];
  $defs=[
   'executive'=>['group'=>'Estratégico','name'=>'Resumo executivo','icon'=>'fa-chart-line','permission'=>'strategy.manage','description'=>'Indicadores consolidados e comparação com o intervalo anterior de mesma duração.','date'=>'Período de desempenho','required'=>true,'search'=>false,'columns'=>[$c('title','Indicador','text',48),$c('current','Período selecionado','text',26),$c('previous','Intervalo anterior','text',26)]],
   'cashflow'=>['group'=>'Financeiro','name'=>'Fluxo de caixa realizado','icon'=>'fa-chart-column','permission'=>'finance.manage','description'=>'Recebimentos e pagamentos válidos por dia de baixa. Resultado registrado, não saldo bancário.','date'=>'Data do pagamento','required'=>true,'search'=>false,'order'=>'r.date_key ASC','columns'=>[$c('date_key','Data','date',20),$c('received','Entradas','money',27),$c('paid','Saídas','money',27),$c('net','Resultado','money',26)],'metrics'=>[$m('Recebido','SUM(r.received)','money'),$m('Pago','SUM(r.paid)','money'),$m('Resultado','SUM(r.net)','money')]],
   'receivables'=>['group'=>'Financeiro','name'=>'Contas a receber','icon'=>'fa-money-bill-transfer','permission'=>'finance.manage','description'=>'Parcelas por vencimento, com recebimentos, situação atual e saldo pendente. Totais excluem canceladas.','date'=>'Vencimento da parcela','client'=>true,'states'=>Finance::STATUSES,'prefix'=>'COB','order'=>'r.date_key ASC,r.id ASC','columns'=>[$ref,$client,$title,$due,$state,$amount,$c('settled','Recebido','money',18),$c('balance','Saldo','money',18)],'metrics'=>[$m('Valor válido','SUM(r.valid_amount)','money'),$m('Recebido','SUM(r.settled)','money'),$m('Saldo a receber','SUM(r.balance)','money'),$m('Saldo vencido',"SUM(CASE WHEN r.state='overdue' THEN r.balance ELSE 0 END)",'money')]],
   'payables'=>['group'=>'Financeiro','name'=>'Contas a pagar','icon'=>'fa-file-invoice-dollar','permission'=>'finance.manage','description'=>'Despesas por fornecedor, categoria e vencimento, com valores pagos e saldo atual. Totais excluem canceladas.','date'=>'Vencimento da parcela','states'=>Expense::STATUSES,'facets'=>Expense::CATEGORIES,'prefix'=>'PAG','order'=>'r.date_key ASC,r.id ASC','columns'=>[$ref,$c('party','Fornecedor','text',27),$title,$c('facet','Categoria','facet',26),$due,$state,$amount,$c('settled','Pago','money',18),$c('balance','Saldo','money',18)],'metrics'=>[$m('Valor válido','SUM(r.valid_amount)','money'),$m('Pago','SUM(r.settled)','money'),$m('Saldo a pagar','SUM(r.balance)','money'),$m('Saldo vencido',"SUM(CASE WHEN r.state='overdue' THEN r.balance ELSE 0 END)",'money')]],
   'receipt_payments'=>['group'=>'Financeiro','name'=>'Recebimentos realizados','icon'=>'fa-arrow-trend-up','permission'=>'finance.manage','description'=>'Baixas válidas por data efetiva e cliente, incluindo recebimentos parciais. Exclui estornos e parcelas canceladas.','date'=>'Data do recebimento','required'=>true,'client'=>true,'facets'=>Finance::METHODS,'facet_label'=>'Forma de recebimento','prefix'=>'REC','order'=>'r.date_key DESC,r.id DESC','columns'=>[$ref,$client,$title,$c('date_key','Recebido em','date',19),$c('facet','Forma','facet',19),$amount],'metrics'=>[$m('Total recebido','SUM(r.amount)','money')]],
   'expense_payments'=>['group'=>'Financeiro','name'=>'Pagamentos realizados','icon'=>'fa-arrow-trend-down','permission'=>'finance.manage','description'=>'Pagamentos válidos por data efetiva, fornecedor e categoria, incluindo pagamentos parciais. Exclui estornos e parcelas canceladas.','date'=>'Data do pagamento','required'=>true,'facets'=>Expense::CATEGORIES,'prefix'=>'SAI','order'=>'r.date_key DESC,r.id DESC','columns'=>[$ref,$c('party','Fornecedor','text',25),$title,$c('facet','Categoria','facet',24),$c('date_key','Pago em','date',17),$c('method','Forma','method',18),$amount],'metrics'=>[$m('Total pago','SUM(r.amount)','money')]],
   'delinquency'=>['group'=>'Financeiro','name'=>'Inadimplência de clientes','icon'=>'fa-triangle-exclamation','permission'=>'finance.manage','description'=>'Recebíveis não cancelados, vencidos e ainda com saldo. Dias de atraso contados até hoje.','date'=>'Vencimento original / atual da parcela','client'=>true,'prefix'=>'COB','order'=>'r.date_key ASC,r.id ASC','columns'=>[$ref,$client,$title,$due,$c('days_late','Dias em atraso','number',19),$amount,$c('settled','Recebido','money',19),$c('balance','Saldo devedor','money',21)],'metrics'=>[$m('Saldo devedor','SUM(r.balance)','money'),$m('Clientes distintos','COUNT(DISTINCT r.client_id)'),$m('Maior atraso (dias)','MAX(r.days_late)')]],
   'leads'=>['group'=>'Comercial','name'=>'Leads e canais de aquisição','icon'=>'fa-address-book','permission'=>'leads.manage','description'=>'Leads pela data de cadastro e situação atual, com origem da oportunidade.','date'=>'Cadastro do lead','date_type'=>'utc','required'=>true,'states'=>Lead::STATUSES,'facets'=>Lead::SOURCES,'facet_label'=>'Origem','prefix'=>'PM','columns'=>[$ref,$c('title','Lead','text',33),$c('party','Empresa','text',28),$c('service','Serviço de interesse','text',32),$c('facet','Origem','facet',20),$state,$c('date_key','Cadastro','utc',24)],'metrics'=>[$m('Convertidos',"SUM(CASE WHEN r.state='won' THEN 1 ELSE 0 END)"),$m('Perdidos',"SUM(CASE WHEN r.state='lost' THEN 1 ELSE 0 END)")]],
   'proposals'=>['group'=>'Comercial','name'=>'Propostas comerciais','icon'=>'fa-file-invoice','permission'=>'proposals.manage','description'=>'Propostas por data de cadastro, cliente vinculado e situação atual, com valor negociado. Valores não são recebimentos.','date'=>'Cadastro da proposta','date_type'=>'utc','required'=>true,'client'=>true,'states'=>Proposal::STATUSES,'prefix'=>'PRO','columns'=>[$ref,$title,$c('party','Lead / cliente','text',30),$state,$c('date_key','Cadastro','utc',23),$c('valid_until','Validade','date',18),$amount],'metrics'=>[$m('Valor listado','SUM(r.amount)','money'),$m('Aceitas',"SUM(CASE WHEN r.state='accepted' THEN 1 ELSE 0 END)"),$m('Valor aceito',"SUM(CASE WHEN r.state='accepted' THEN r.amount ELSE 0 END)",'money')]],
   'clients'=>['group'=>'Comercial','name'=>'Carteira de clientes','icon'=>'fa-users','permission'=>'clients.manage','description'=>'Clientes cadastrados, empresas e situação atual, sem documentos, telefones ou e-mails.','date'=>'Cadastro do cliente','date_type'=>'utc','states'=>Client::STATUSES,'prefix'=>'CLI','columns'=>[$ref,$c('title','Nome','text',40),$c('party','Empresa','text',40),$state,$c('date_key','Cadastro','utc',25)],'metrics'=>[$m('Ativos',"SUM(CASE WHEN r.state='active' THEN 1 ELSE 0 END)"),$m('Inativos',"SUM(CASE WHEN r.state='inactive' THEN 1 ELSE 0 END)")]],
   'contracts'=>['group'=>'Comercial','name'=>'Contratos e vigências','icon'=>'fa-file-contract','permission'=>'contracts.manage','description'=>'Contratos por início de vigência, cliente e estado atual. Valores contratuais não são recebimentos.','date'=>'Início da vigência','client'=>true,'states'=>Contract::STATUSES,'prefix'=>'CTR','columns'=>[$ref,$title,$client,$c('date_key','Início','date',17),$c('end_date','Término','date',17),$state,$amount],'metrics'=>[$m('Vigentes',"SUM(CASE WHEN r.state='active' THEN 1 ELSE 0 END)"),$m('Vencidos',"SUM(CASE WHEN r.state='expired' THEN 1 ELSE 0 END)"),$m('Valor vigente',"SUM(CASE WHEN r.state='active' THEN r.amount ELSE 0 END)",'money')]],
   'catalog'=>['group'=>'Comercial','name'=>'Catálogo e precificação','icon'=>'fa-tags','permission'=>'commercial.manage','description'=>'Preços, custos e margem bruta estimada atuais por item. Não soma preços de unidades comerciais diferentes.','states'=>CommercialCatalog::STATUSES,'facets'=>CommercialCatalog::KINDS,'facet_label'=>'Tipo de item','prefix'=>'CAT','columns'=>[$ref,$c('title','Item','text',38),$c('party','Categoria','text',25),$c('facet','Tipo','facet',18),$c('billing_unit','Unidade','unit',19),$state,$c('amount','Venda','money',18),$c('cost','Custo','money',18),$c('margin','Margem %','percent',18)],'metrics'=>[$m('Ativos',"SUM(CASE WHEN r.state='active' THEN 1 ELSE 0 END)"),$m('Ativos abaixo do custo',"SUM(CASE WHEN r.state='active' AND r.amount<r.cost THEN 1 ELSE 0 END)")]],
   'projects'=>['group'=>'Operacional','name'=>'Projetos e entregas','icon'=>'fa-list-check','permission'=>'work.manage','description'=>'Projetos por início definido, cliente, prazo e estado atual. Atrasos são destacados separadamente.','date'=>'Início do projeto','client'=>true,'states'=>['overdue'=>'Atrasado']+WorkProject::STATUSES,'prefix'=>'PRJ','columns'=>[$ref,$c('title','Projeto','text',36),$client,$c('date_key','Início','date',16),$c('due_date','Prazo','date',16),$state,$c('deliveries','Entregas','number',15),$c('approved','Aprovadas','number',15)],'metrics'=>[$m('Atrasados',"SUM(CASE WHEN r.state='overdue' THEN 1 ELSE 0 END)"),$m('Concluídos',"SUM(CASE WHEN r.state='completed' THEN 1 ELSE 0 END)"),$m('Entregas aprovadas','SUM(r.approved)')]],
   'services'=>['group'=>'Operacional','name'=>'Serviços recorrentes','icon'=>'fa-arrows-rotate','permission'=>'services.manage','description'=>'Carteira de serviços, periodicidade, próximos vencimentos e valores por ciclo. MRR apenas de serviços ativos já iniciados e clientes ativos.','date'=>'Próxima renovação','client'=>true,'states'=>RecurringService::STATES,'facets'=>RecurringService::KINDS,'facet_label'=>'Tipo de serviço','prefix'=>'SRV','order'=>'r.date_key ASC,r.id ASC','columns'=>[$ref,$c('title','Serviço','text',30),$client,$c('facet','Tipo','facet',20),$c('cycle_months','Ciclo','cycle',17),$c('date_key','Renovação','date',17),$state,$c('amount','Preço/ciclo','money',18),$c('cost','Custo/ciclo','money',18)],'metrics'=>[$m('MRR estimado','ROUND(SUM(r.mrr))','money'),$m('Custo mensal','ROUND(SUM(r.month_cost))','money'),$m('Renovações atrasadas',"SUM(CASE WHEN r.state='overdue' THEN 1 ELSE 0 END)")]],
   'renewals'=>['group'=>'Operacional','name'=>'Histórico de renovações','icon'=>'fa-calendar-check','permission'=>'services.manage','description'=>'Renovações executadas no período, valores históricos por ciclo, sem tratar renovação como baixa financeira.','date'=>'Data da renovação','required'=>true,'client'=>true,'prefix'=>'REN','order'=>'r.date_key DESC,r.id DESC','columns'=>[$ref,$c('title','Serviço','text',36),$client,$c('date_key','Renovado em','date',20),$c('cycle_due','Competência','date',20),$c('next_due','Próximo prazo','date',20),$c('amount','Preço/ciclo','money',20),$c('cost','Custo/ciclo','money',20)],'metrics'=>[$m('Valor dos ciclos','SUM(r.amount)','money'),$m('Custo dos ciclos','SUM(r.cost)','money')]],
   'support'=>['group'=>'Operacional','name'=>'Solicitações e atendimento','icon'=>'fa-comments','permission'=>'support.manage','description'=>'Solicitações cadastradas, situação e prazo atual, sem mensagens ou notas privadas.','date'=>'Abertura da solicitação','date_type'=>'utc','client'=>true,'states'=>SupportTicket::STATUSES,'prefix'=>'SOL','columns'=>[$ref,$c('title','Assunto','text',39),$client,$state,$c('date_key','Abertura','utc',23),$c('due_date','Prazo','date',18),$c('late','Prazo vencido','yesno',18)],'metrics'=>[$m('Em aberto',"SUM(CASE WHEN r.state NOT IN ('resolved','closed') THEN 1 ELSE 0 END)"),$m('Atrasadas','SUM(r.late)')]],
   'reviews'=>['group'=>'Operacional','name'=>'Avaliações de clientes','icon'=>'fa-star','permission'=>'testimonials.manage','description'=>'Avaliações válidas com consentimento, inclusive pendentes ou ocultas. Retiradas e textos de depoimentos são excluídos.','date'=>'Último envio consentido','date_type'=>'utc','client'=>true,'states'=>array_diff_key(Testimonial::STATUSES,['withdrawn'=>true]),'prefix'=>'AVA','columns'=>[$ref,$c('title','Nome público','text',38),$client,$c('rating','Nota','number',12),$state,$c('date_key','Envio','utc',24)],'metrics'=>[$m('Nota média (1–5)','AVG(r.rating)','decimal'),$m('Publicadas',"SUM(CASE WHEN r.state='published' THEN 1 ELSE 0 END)")]],
   'agenda'=>['group'=>'Operacional','name'=>'Agenda comercial e operacional','icon'=>'fa-calendar-days','permission'=>'agenda.manage','description'=>'Compromissos pelo início local, situação e cliente associado, sem links ou notas internas.','date'=>'Início do compromisso','date_type'=>'local','states'=>Agenda::STATUSES,'client'=>true,'prefix'=>'AGE','order'=>'r.date_key ASC,r.id ASC','columns'=>[$ref,$c('title','Compromisso','text',42),$client,$c('date_key','Início','local',23),$c('ends_at','Fim','local',23),$state],'metrics'=>[$m('Concluídos',"SUM(CASE WHEN r.state='completed' THEN 1 ELSE 0 END)"),$m('Agendados / confirmados',"SUM(CASE WHEN r.state IN ('scheduled','confirmed') THEN 1 ELSE 0 END)")]],
  ];
  foreach($defs as $key=>&$d)$d=$d+['key'=>$key]+$default;unset($d);return $defs;
 }
 // Query aliases and SQL fragments are defined here, not constructed from filter values.
 private const SQL=[
  'leads'=>"SELECT l.id,l.name title,l.company party,l.service,l.source facet,l.status state,l.created_at date_key FROM leads l",
  'proposals'=>"SELECT p.id,p.title,COALESCE(c.name,l.name) party,cl.client_id,CASE WHEN p.status='sent' AND p.valid_until<? THEN 'expired' ELSE p.status END state,p.created_at date_key,p.valid_until,p.total_cents amount FROM proposals p JOIN leads l ON l.id=p.lead_id LEFT JOIN client_leads cl ON cl.lead_id=l.id LEFT JOIN clients c ON c.id=cl.client_id",
  'clients'=>"SELECT c.id,c.name title,c.company party,c.status state,c.created_at date_key FROM clients c",
  'contracts'=>"SELECT t.id,t.title,c.name party,t.client_id,t.start_date date_key,t.end_date,t.total_cents amount,CASE WHEN t.status='active' AND t.end_date<? THEN 'expired' WHEN t.status='active' AND t.start_date>? THEN 'scheduled' ELSE t.status END state FROM contracts t JOIN clients c ON c.id=t.client_id",
  'projects'=>"SELECT w.id,w.title,c.name party,t.client_id,w.start_date date_key,w.due_date,CASE WHEN w.status IN ('planned','in_progress','paused') AND w.due_date<? THEN 'overdue' ELSE w.status END state,COALESCE(d.deliveries,0) deliveries,COALESCE(d.approved,0) approved FROM work_projects w JOIN contracts t ON t.id=w.contract_id JOIN clients c ON c.id=t.client_id LEFT JOIN (SELECT project_id,COUNT(*) deliveries,SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) approved FROM work_deliveries GROUP BY project_id) d ON d.project_id=w.id",
  'receivables'=>"SELECT r.id,r.description title,c.name party,t.client_id,r.due_date date_key,r.amount_cents amount,CASE WHEN r.cancelled=0 THEN r.amount_cents ELSE 0 END valid_amount,CASE WHEN r.cancelled=0 THEN COALESCE(p.settled,0) ELSE 0 END settled,CASE WHEN r.cancelled=0 THEN GREATEST(CAST(r.amount_cents AS SIGNED)-CAST(COALESCE(p.settled,0) AS SIGNED),0) ELSE 0 END balance,CASE WHEN r.cancelled=1 THEN 'cancelled' WHEN COALESCE(p.settled,0)>=r.amount_cents THEN 'paid' WHEN r.due_date<? THEN 'overdue' WHEN COALESCE(p.settled,0)>0 THEN 'partial' ELSE 'pending' END state FROM finance_receivables r JOIN finance_plans f ON f.id=r.plan_id JOIN contracts t ON t.id=f.contract_id JOIN clients c ON c.id=t.client_id LEFT JOIN (SELECT receivable_id,SUM(amount_cents) settled FROM finance_payments WHERE reversed_at IS NULL GROUP BY receivable_id) p ON p.receivable_id=r.id",
  'payables'=>"SELECT r.id,f.description title,f.supplier party,f.category facet,r.due_date date_key,r.amount_cents amount,CASE WHEN r.cancelled=0 THEN r.amount_cents ELSE 0 END valid_amount,CASE WHEN r.cancelled=0 THEN COALESCE(p.settled,0) ELSE 0 END settled,CASE WHEN r.cancelled=0 THEN GREATEST(CAST(r.amount_cents AS SIGNED)-CAST(COALESCE(p.settled,0) AS SIGNED),0) ELSE 0 END balance,CASE WHEN r.cancelled=1 THEN 'cancelled' WHEN COALESCE(p.settled,0)>=r.amount_cents THEN 'paid' WHEN r.due_date<? THEN 'overdue' WHEN COALESCE(p.settled,0)>0 THEN 'partial' ELSE 'pending' END state FROM finance_payables r JOIN finance_expense_plans f ON f.id=r.plan_id LEFT JOIN (SELECT payable_id,SUM(amount_cents) settled FROM finance_expense_payments WHERE reversed_at IS NULL GROUP BY payable_id) p ON p.payable_id=r.id",
  'receipt_payments'=>"SELECT p.id,r.description title,c.name party,t.client_id,p.paid_date date_key,p.method facet,p.amount_cents amount FROM finance_payments p JOIN finance_receivables r ON r.id=p.receivable_id JOIN finance_plans f ON f.id=r.plan_id JOIN contracts t ON t.id=f.contract_id JOIN clients c ON c.id=t.client_id WHERE p.reversed_at IS NULL AND r.cancelled=0",
  'expense_payments'=>"SELECT p.id,f.description title,f.supplier party,f.category facet,p.method,p.paid_date date_key,p.amount_cents amount FROM finance_expense_payments p JOIN finance_payables r ON r.id=p.payable_id JOIN finance_expense_plans f ON f.id=r.plan_id WHERE p.reversed_at IS NULL AND r.cancelled=0",
  'cashflow'=>"SELECT x.date_key,SUM(x.received) received,SUM(x.paid) paid,SUM(x.received)-SUM(x.paid) net FROM (SELECT p.paid_date date_key,SUM(CAST(p.amount_cents AS SIGNED)) received,0 paid FROM finance_payments p JOIN finance_receivables r ON r.id=p.receivable_id WHERE p.reversed_at IS NULL AND r.cancelled=0 AND p.paid_date>=? AND p.paid_date<? GROUP BY p.paid_date UNION ALL SELECT p.paid_date date_key,0 received,SUM(CAST(p.amount_cents AS SIGNED)) paid FROM finance_expense_payments p JOIN finance_payables r ON r.id=p.payable_id WHERE p.reversed_at IS NULL AND r.cancelled=0 AND p.paid_date>=? AND p.paid_date<? GROUP BY p.paid_date) x GROUP BY x.date_key",
  'catalog'=>"SELECT i.id,i.title,COALESCE(c.name,'Sem categoria') party,i.kind facet,i.billing_unit,CASE WHEN i.active=1 THEN 'active' ELSE 'archived' END state,i.price_cents amount,i.cost_cents cost,CASE WHEN i.price_cents>0 THEN 100.0*(CAST(i.price_cents AS SIGNED)-CAST(i.cost_cents AS SIGNED))/i.price_cents ELSE NULL END margin FROM commercial_catalog i LEFT JOIN commercial_categories c ON c.id=i.category_id",
  'services'=>"SELECT s.id,s.title,c.name party,s.client_id,s.kind facet,s.cycle_months,s.next_due date_key,s.charge_cents amount,s.cost_cents cost,CASE WHEN s.status<>'active' THEN s.status WHEN c.status<>'active' THEN 'inactive_client' WHEN s.start_date>? THEN 'scheduled' WHEN s.next_due<? THEN 'overdue' WHEN s.next_due<=? THEN 'due' ELSE 'active' END state,CASE WHEN s.status='active' AND c.status='active' AND s.start_date<=? THEN s.charge_cents*1.0/NULLIF(s.cycle_months,0) ELSE 0 END mrr,CASE WHEN s.status='active' AND c.status='active' AND s.start_date<=? THEN s.cost_cents*1.0/NULLIF(s.cycle_months,0) ELSE 0 END month_cost FROM recurring_services s JOIN clients c ON c.id=s.client_id",
  'renewals'=>"SELECT r.id,s.title,c.name party,s.client_id,r.renewed_on date_key,r.cycle_due,r.next_due,r.charge_cents amount,r.cost_cents cost FROM service_renewals r JOIN recurring_services s ON s.id=r.service_id JOIN clients c ON c.id=s.client_id",
  'support'=>"SELECT s.id,s.subject title,c.name party,s.client_id,s.status state,s.created_at date_key,s.due_date,CASE WHEN s.status NOT IN ('resolved','closed') AND s.due_date<? THEN 1 ELSE 0 END late FROM support_tickets s JOIN clients c ON c.id=s.client_id",
  'reviews'=>"SELECT t.id,t.public_name title,c.name party,t.client_id,t.rating,t.status state,t.consented_at date_key FROM client_testimonials t JOIN clients c ON c.id=t.client_id WHERE t.status IN ('pending','published','hidden') AND t.consented_at IS NOT NULL AND t.rating BETWEEN 1 AND 5",
  'agenda'=>"SELECT e.id,e.title,COALESCE(c.name,'Sem vínculo') party,e.client_id,e.starts_at date_key,e.ends_at,e.status state FROM agenda_events e LEFT JOIN clients c ON c.id=e.client_id",
 ];
 private static function string(array $raw,string $key,int $size=120):string{
  $v=$raw[$key]??'';if(!is_string($v)||!mb_check_encoding($v,'UTF-8')||mb_strlen($v)>$size||preg_match('/[\x00-\x1F\x7F]/',$v))throw new InvalidArgumentException('Filtro inválido. Confira os campos.');return trim($v);
 }
 private static function date(string $v):DateTimeImmutable{
  $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v,new DateTimeZone('America/Fortaleza'));
  if(!$d||$d->format('Y-m-d')!==$v||$v<'2000-01-01'||$v>'2100-12-31')throw new InvalidArgumentException('Informe datas válidas entre 2000 e 2100.');return $d;
 }
 public static function defaults(array $d,?string $today=null):array{
  $today=$today??Lead::today();return ['from'=>$d['required']?substr($today,0,7).'-01':'','to'=>$d['required']?$today:'','q'=>'','status'=>'','client_id'=>'','facet'=>''];
 }
 public static function filters(array $d,array $raw,?string $today=null):array{
  $today=$today??Lead::today();$f=self::defaults($d,$today);
  foreach(['from','to','q','status','client_id','facet'] as $k)if(array_key_exists($k,$raw))$f[$k]=self::string($raw,$k);
  if(!$d['date']){$f['from']='';$f['to']='';}
  elseif($f['from']!==''||$f['to']!==''||$d['required']){
   $start=self::date($f['from']);$last=self::date($f['to']);
   if($start>$last||$start->diff($last)->days>365)throw new InvalidArgumentException('Escolha um intervalo de até 366 dias, com início anterior ou igual ao fim.');
   if(in_array($d['key'],['executive','cashflow'],true)&&$f['to']>$today)throw new InvalidArgumentException('O período de resultados realizados não pode terminar no futuro.');
  }
  if(!$d['states'])$f['status']='';elseif($f['status']!==''&&!isset($d['states'][$f['status']]))throw new InvalidArgumentException('Situação inválida.');
  if(!$d['facets'])$f['facet']='';elseif($f['facet']!==''&&!isset($d['facets'][$f['facet']]))throw new InvalidArgumentException('Categoria ou tipo inválido.');
  if(!$d['client'])$f['client_id']='';elseif($f['client_id']!==''&&!preg_match('/^[1-9][0-9]{0,17}$/D',$f['client_id']))throw new InvalidArgumentException('Cliente inválido.');
  if(!$d['search'])$f['q']='';return $f;
 }
 private static function bounds(array $d,array $f):array{
  $start=self::date($f['from']);$end=self::date($f['to'])->modify('+1 day');
  if($d['date_type']==='utc'){$z=new DateTimeZone('UTC');return [$start->setTimezone($z)->format('Y-m-d H:i:s'),$end->setTimezone($z)->format('Y-m-d H:i:s')];}
  $fmt=$d['date_type']==='local'?'Y-m-d H:i:s':'Y-m-d';return [$start->format($fmt),$end->format($fmt)];
 }
 private static function source(array $d,array $f):array{
  $key=$d['key'];$today=Lead::today();$sql=self::SQL[$key==='delinquency'?'receivables':$key];$args=[];
  if(in_array($key,['proposals','projects','receivables','payables','delinquency','support'],true))$args=[$today];
  elseif($key==='contracts')$args=[$today,$today];
  elseif($key==='services')$args=[$today,$today,RecurringService::horizon(),$today,$today];
  elseif($key==='cashflow')$args=[...self::bounds($d,$f),...self::bounds($d,$f)];
  if($key==='delinquency'){$sql="SELECT b.*,DATEDIFF(?,b.date_key) days_late FROM (".$sql.") b WHERE b.state='overdue' AND b.balance>0";$args=[$today,...$args];}
  $w=[];
  if($d['date']&&$f['from']!==''&&$key!=='cashflow'){$w[]='r.date_key>=? AND r.date_key<?';array_push($args,...self::bounds($d,$f));}
  foreach(['status'=>'state','facet'=>'facet','client_id'=>'client_id'] as $k=>$column)if($f[$k]!==''){$w[]='r.'.$column.'=?';$args[]=$f[$k];}
  if($f['q']!==''){
   $like=Client::like($f['q']);$expr=["r.title LIKE ? ESCAPE '!'","r.party LIKE ? ESCAPE '!'"];$args[]=$like;$args[]=$like;
   if(preg_match('/^(?:[A-Z]{2,4}-)?0*([1-9][0-9]{0,17})$/iD',$f['q'],$m)){$expr[]='r.id=?';$args[]=$m[1];}
   $w[]='('.implode(' OR ',$expr).')';
  }
  return [' FROM ('.$sql.') r'.($w?' WHERE '.implode(' AND ',$w):''),$args];
 }
 private static function rows(string $sql,array $args=[]):array{$s=Database::pdo()->prepare($sql);$s->execute($args);return $s->fetchAll();}
 private static function executive(array $f):array{
  $p=StrategicDashboard::period('custom',$f['from'],$f['to']);$a=StrategicDashboard::results($p,false);$b=StrategicDashboard::results($p['previous'],false);
  $metrics=['received'=>['Recebimentos','money'],'paid'=>['Pagamentos','money'],'net'=>['Resultado registrado','money'],'leads'=>['Novos leads','number'],'proposals_created'=>['Propostas criadas','number'],'sent'=>['Propostas enviadas','number'],'accepted'=>['Propostas aceitas','number'],'rejected'=>['Propostas recusadas','number'],'accepted_value'=>['Valor aceito','money'],'acceptance'=>['Taxa de aceitação','percent'],'lead_win_rate'=>['Conversão dos leads encerrados','percent'],'ticket_average'=>['Ticket médio aceito','money'],'clients_new'=>['Novos clientes','number'],'contracts_activated'=>['Contratos ativados','number'],'projects_completed'=>['Projetos concluídos','number'],'tickets_opened'=>['Solicitações abertas','number'],'renewals'=>['Renovações realizadas','number']];
  $rows=[];foreach($metrics as $k=>[$label,$type])$rows[]=['title'=>$label,'current'=>self::value($a[$k],$type,[]),'previous'=>self::value($b[$k],$type,[])];
  return ['rows'=>$rows,'extra'=>'Anterior: '.self::value($p['previous']['from'],'date',[]).' a '.self::value($p['previous']['to'],'date',[]).'. Propostas aceitas não são recebimentos; resultado não é lucro contábil.'];
 }
 public static function run(array $d,array $f,int $page=1,?string $export=null):array{
  if($d['key']==='executive'){$data=self::executive($f);return ['items'=>$data['rows'],'total'=>count($data['rows']),'page'=>1,'pages'=>1,'metrics'=>[],'extra'=>$data['extra']];}
  [$from,$args]=self::source($d,$f);$fields=['COUNT(*) total'];foreach($d['metrics'] as $i=>$m)$fields[]=$m['expr'].' m'.$i;
  $stats=self::rows('SELECT '.implode(',',$fields).$from,$args)[0];$total=(int)$stats['total'];$pages=max(1,(int)ceil($total/self::PAGE_SIZE));$page=max(1,min($page,$pages));
  if($export!==null){$limit=$export==='pdf'?self::PDF_LIMIT:self::CSV_LIMIT;if($total>$limit)throw new InvalidArgumentException('O relatório contém '.$total.' registros. Limite por arquivo: '.$limit.'. Restrinja os filtros para exportar todos os resultados.');$offset=0;$page=1;}
  else{$limit=self::PAGE_SIZE;$offset=($page-1)*$limit;}
  $items=self::rows('SELECT r.*'.$from.' ORDER BY '.$d['order'].' LIMIT '.$limit.' OFFSET '.$offset,$args);
  $metrics=[];foreach($d['metrics'] as $i=>$m)$metrics[]=['label'=>$m['label'],'value'=>$stats['m'.$i]??($m['type']==='decimal'?null:0),'type'=>$m['type']];
  return ['items'=>$items,'total'=>$total,'page'=>$page,'pages'=>$pages,'metrics'=>$metrics,'extra'=>''];
 }
 public static function clients():array{return self::rows('SELECT id,name,company FROM clients ORDER BY name,id');}
 public static function clientLabel(string $id):string{if($id==='')return '';return self::rows('SELECT name FROM clients WHERE id=?',[$id])[0]['name']??('Cliente #'.$id);}
 public static function context(array $d,array $f):string{
  $parts=[];if($d['date'])$parts[]=$d['date'].': '.($f['from']!==''?self::value($f['from'],'date',[]).' a '.self::value($f['to'],'date',[]):'Todas as datas');
  if($f['status']!=='')$parts[]='Situação: '.$d['states'][$f['status']];
  if($f['facet']!=='')$parts[]=$d['facet_label'].': '.$d['facets'][$f['facet']];
  if($f['client_id']!=='')$parts[]='Cliente: '.self::clientLabel($f['client_id']);
  if($f['q']!=='')$parts[]='Busca: '.$f['q'];
  return $parts?implode(' | ',$parts):'Todos os registros';
 }
 public static function value($value,string $type,array $d,bool $csv=false):string{
  if($value===null||$value==='')return $csv?'':'—';
  switch($type){
   case 'money':return $csv?Proposal::decimal((int)round((float)$value)):Proposal::money((int)round((float)$value));
   case 'number':return $csv?(string)(int)$value:number_format((int)$value,0,',','.');
   case 'decimal':return number_format((float)$value,2,',',$csv?'':'.');
   case 'percent':return number_format((float)$value,2,',',$csv?'':'.').($csv?'':'%');
   case 'date':return substr((string)$value,8,2).'/'.substr((string)$value,5,2).'/'.substr((string)$value,0,4);
   case 'utc':return Lead::dateTime((string)$value);
   case 'local':return self::value(substr((string)$value,0,10),'date',[]).' '.substr((string)$value,11,5);
   case 'ref':return $d['prefix'].'-'.str_pad((string)$value,5,'0',STR_PAD_LEFT);
   case 'state':return $d['states'][$value]??(string)$value;
   case 'facet':return $d['facets'][$value]??(string)$value;
   case 'method':return Finance::METHODS[$value]??(string)$value;
   case 'cycle':return RecurringService::CYCLES[(int)$value]??((string)$value.' meses');
   case 'unit':return CommercialCatalog::UNITS[$value]??(string)$value;
   case 'yesno':return (int)$value?'Sim':'Não';
   default:return (string)$value;
  }
 }
 public static function csvCell($value,array $column,array $d):string{
  $v=self::value($value,$column['type'],$d,true);
  if(!in_array($column['type'],['money','number','percent','decimal'],true)&&preg_match('/^[\s\x{FEFF}\x{200B}]*[=+\-@]/u',$v))$v="'".$v;
  return $v;
 }
}
