<?php
use App\Core\Csrf;
use App\Models\{StrategicDashboard as Strategy,Lead,Finance,Expense,Proposal,WorkProject,RecurringService};
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$money=static fn($v)=>Finance::money((int)$v);
$num=static fn($v)=>number_format((int)$v,0,',','.');
$pct=static fn($v)=>$v===null?'—':number_format((float)$v,1,',','.').'%';
$date=static fn($v)=>substr($v,8,2).'/'.substr($v,5,2).'/'.substr($v,0,4);
$rangeLabel=static fn($p)=>$date($p['from']).' a '.$date($p['to']);
$url=static fn($path)=>$e(base_url($path));
$fmt=static fn($v,$type)=>$v===null?'—':($type==='money'?$money($v):($type==='rate'?$pct($v):$num($v)));
$periodQuery=http_build_query(['period'=>$period['preset'],'from'=>$period['from'],'to'=>$period['to']]);
$cards=[
 ['received','Recebimentos','money','fa-arrow-trend-up','sd-in'],
 ['paid','Pagamentos','money','fa-arrow-trend-down','sd-out'],
 ['net','Resultado de caixa registrado','money','fa-wallet','sd-net'],
 ['accepted_value','Valor de propostas aceitas','money','fa-file-invoice-dollar','sd-info'],
 ['leads','Novos leads','count','fa-user-plus','sd-info'],
 ['acceptance','Taxa de aceitação','rate','fa-bullseye','sd-info'],
 ['ticket_average','Ticket médio aceito','money','fa-receipt','sd-info'],
 ['projects_completed','Projetos concluídos','count','fa-circle-check','sd-in'],
];
$cardsMini=static function(array $items)use($e,$url,$fmt){?><div class="sd-mini-grid"><?php foreach($items as $i):?><a class="sd-mini" href="<?= $url($i[3]) ?>"><span><?= $e($i[0]) ?></span><strong><?= $e($fmt($i[1],$i[2])) ?></strong></a><?php endforeach;?></div><?php };
$sectionTop=static function(string $label,string $link,string $path)use($e,$url){?><div class="sd-section-head"><h2><?= $e($label) ?></h2><a class="sd-link" href="<?= $url($path) ?>"><?= $e($link) ?> <i class="fa-solid fa-angle-right" aria-hidden="true"></i></a></div><?php };
$breakdown=static function(array $data,string $empty)use($e,$num){$max=max([1,...array_map(static fn($r)=>(int)$r[1],$data)]);if(!$data){?><p class="sd-empty"><?= $e($empty) ?></p><?php return;}?><div class="sd-breakdown"><?php foreach($data as [$label,$value,$display]):?><div class="sd-break-row"><div><span><?= $e($label) ?></span><strong><?= $e($display) ?></strong></div><progress value="<?= max(0,(int)$value) ?>" max="<?= $max ?>" aria-label="<?= $e($label) ?>"></progress></div><?php endforeach;?></div><?php };
$series=$results['cash_series'];$max=1;foreach($series as $r)$max=max($max,$r['received'],$r['paid']);
$sourceRows=[];foreach($results['lead_sources'] as $s)$sourceRows[]=[Lead::SOURCES[$s['source']]??$s['source'],(int)$s['n'],$num($s['n'])];
$leadRows=[];foreach(Lead::STATUSES as $key=>$label)$leadRows[]=[$label,$results['lead_states'][$key],$num($results['lead_states'][$key])];
$expenseRows=[];foreach($results['expense_categories'] as $r)$expenseRows[]=[Expense::CATEGORIES[$r['category']]??$r['category'],(int)$r['cents'],$money($r['cents'])];
$recRows=[];foreach($snapshot['recurring']['breakdown'] as $r)$recRows[]=[RecurringService::KINDS[$r['kind']]??$r['kind'],(int)$r['mrr'],$money($r['mrr'])];
$title='Dashboard estratégico';$active='strategy';ob_start();
?>
<div class="sd">
<header class="sd-header">
 <div><h1 class="pm-heading">Dashboard estratégico</h1><p class="pm-muted">Indicadores comerciais, financeiros e operacionais da sua agência.</p></div>
 <div class="sd-actions"><?php if(\App\Core\AdminAuth::can('reports.manage')):?><a class="btn btn-outline-info" href="<?= $url('admin/relatorios') ?>"><i class="fa-solid fa-chart-pie me-1"></i> Relatórios</a><?php endif;?><a class="btn btn-outline-secondary" href="<?= $url('admin/conteudo') ?>"><i class="fa-solid fa-newspaper me-1"></i> Conteúdo do site</a><a class="btn btn-outline-info" href="<?= $url('admin/dashboard-estrategico/exportar?'.$periodQuery) ?>"><i class="fa-solid fa-file-csv me-1"></i> Exportar CSV</a></div>
</header>
<?php if(!empty($flash['message'])):?><div class="alert alert-success" role="status"><?= $e($flash['message']) ?></div><?php endif;?>
<?php if($error!==''):?><div class="alert alert-danger" role="alert"><?= $e($error) ?></div><?php endif;?>
<section class="sd-filter pm-card">
 <form action="<?= $url('admin/dashboard-estrategico') ?>" method="get" class="sd-filter-form" data-sd-filter>
  <label>Período<select class="form-select" name="period" data-sd-preset><?php foreach(Strategy::PRESETS as $k=>$label):?><option value="<?= $e($k) ?>" <?= $period['preset']===$k?'selected':'' ?>><?= $e($label) ?></option><?php endforeach;?></select></label>
  <label>Data inicial<input class="form-control" type="date" name="from" value="<?= $e($period['from']) ?>" min="2000-01-01" max="<?= $e($snapshot['date']) ?>" data-sd-date></label>
  <label>Data final<input class="form-control" type="date" name="to" value="<?= $e($period['to']) ?>" min="2000-01-01" max="<?= $e($snapshot['date']) ?>" data-sd-date></label>
  <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter me-1"></i> Aplicar</button>
 </form>
 <div class="sd-date-caption"><span><i class="fa-regular fa-calendar me-1"></i><?= $e($rangeLabel($period)) ?></span><span>Comparação: <?= $e($rangeLabel($period['previous'])) ?> · mesmos <?= (int)$period['days'] ?> dias</span></div>
</section>
<section aria-label="Indicadores do período" class="sd-kpi-grid">
<?php foreach($cards as [$key,$label,$type,$icon,$color]):
 $value=$results[$key];$old=$previous[$key];$delta=$type==='rate'?($value!==null&&$old!==null?$value-$old:null):($value!==null&&$old!==null?Strategy::variation((int)$value,(int)$old):null);
 if($type==='rate')$change=$delta===null?'—':($delta>0?'+':'').number_format($delta,1,',','.').' p.p.';
 else $change=$delta===null?'—':($delta>0?'+':'').number_format($delta,1,',','.').'%';
?>
 <article class="pm-card sd-kpi">
  <div class="sd-kpi-top"><span class="sd-kpi-label"><?= $e($label) ?></span><span class="sd-icon <?= $e($color) ?>"><i class="fa-solid <?= $e($icon) ?>" aria-hidden="true"></i></span></div>
  <strong class="sd-kpi-value <?= $key==='net'&&$value<0?'sd-negative':'' ?>"><?= $e($fmt($value,$type)) ?></strong>
  <div class="sd-comparison"><span>Anterior: <?= $e($fmt($old,$type)) ?></span><?php if($delta!==null):?><span class="sd-chip" title="Variação em relação ao intervalo anterior"><?= $e($change) ?></span><?php endif;?></div>
 </article>
<?php endforeach;?>
</section>
<p class="sd-note">Recebimentos e pagamentos usam a data da baixa, excluindo estornos e parcelas canceladas. Propostas aceitas representam valor negociado (não dinheiro recebido). O resultado de caixa não é lucro contábil nem saldo bancário.</p>
<div class="sd-grid wide-left">
 <section class="pm-card sd-section">
  <?php $sectionTop('Movimentação de caixa','Visão financeira','admin/financeiro/visao');?>
  <div class="sd-legend"><span><i class="sd-dot in"></i> Recebimentos</span><span><i class="sd-dot out"></i> Pagamentos</span></div>
  <?php if($results['received']===0&&$results['paid']===0):?><div class="sd-chart-empty"><i class="fa-solid fa-chart-column" aria-hidden="true"></i><p>Não existem baixas válidas no período.</p><span>Os valores aparecerão ao registrar recebimentos e pagamentos.</span></div>
  <?php else:?>
  <div class="sd-chart-wrap" tabindex="0" aria-label="Gráfico de movimentação financeira. Role horizontalmente se necessário.">
   <div class="sd-chart" style="--sd-points:<?= count($series) ?>">
   <?php foreach($series as $r):?><div class="sd-column"><div class="sd-bars"><span class="sd-bar in" style="height:<?= $r['received']>0?max(.6,100*$r['received']/$max):0 ?>%" title="<?= $e($r['label'].' · Recebimentos '.$money($r['received'])) ?>"></span><span class="sd-bar out" style="height:<?= $r['paid']>0?max(.6,100*$r['paid']/$max):0 ?>%" title="<?= $e($r['label'].' · Pagamentos '.$money($r['paid'])) ?>"></span></div><span class="sd-axis-label"><?= $e($r['label']) ?></span></div><?php endforeach;?>
   </div>
  </div>
  <?php endif;?>
  <div class="sd-chart-footer"><span>Maior valor por <?= $period['days']<=31?'dia':'mês' ?>: <strong><?= $money($max===1&&$results['received']===0&&$results['paid']===0?0:$max) ?></strong></span><span>Resultado: <strong class="<?= $results['net']<0?'sd-negative':'sd-positive' ?>"><?= $money($results['net']) ?></strong></span></div>
  <details class="sd-details"><summary>Ver valores por <?= $period['days']<=31?'dia':'mês' ?></summary><div class="table-responsive"><table class="table sd-table"><thead><tr><th>Data</th><th>Recebido</th><th>Pago</th><th>Resultado</th></tr></thead><tbody><?php foreach($series as $r):?><tr><td><?= $e($r['label']) ?></td><td><?= $money($r['received']) ?></td><td><?= $money($r['paid']) ?></td><td><?= $money($r['received']-$r['paid']) ?></td></tr><?php endforeach;?></tbody></table></div></details>
 </section>
 <section class="pm-card sd-section">
  <?php $sectionTop('Despesas por categoria','Contas a pagar','admin/financeiro/despesas');?>
  <p class="sd-muted">Pagamentos válidos do período</p>
  <?php $breakdown($expenseRows,'Nenhuma despesa paga no período.');?>
 </section>
</div>
<section id="metas" class="pm-card sd-section">
 <div class="sd-section-head"><div><h2>Metas mensais</h2><p class="sd-muted"><?= $goal?'Mês de '.substr($goal['month_start'],5,2).'/'.substr($goal['month_start'],0,4):'Selecione um mês completo ou o mês atual até hoje.' ?></p></div><?php if(!$goal):?><a class="btn btn-outline-info btn-sm" href="<?= $url('admin/dashboard-estrategico?period=month#metas') ?>">Ver mês atual</a><?php endif;?></div>
 <?php if($goal):?>
 <div class="sd-goal-grid">
 <?php foreach(Strategy::GOALS as $key=>$config):$target=(int)$goal[$key];$actual=(int)$results[$config['metric']];$achievement=Strategy::ratio($actual,$target);$kind=$config['money']?'money':'count';?>
  <article class="sd-goal"><div class="sd-goal-head"><span><?= $e($config['label']) ?></span><?php if($achievement!==null):?><strong class="<?= $achievement>=100?'sd-positive':'' ?>"><?= $pct($achievement) ?></strong><?php endif;?></div><strong class="sd-goal-value"><?= $e($fmt($actual,$kind)) ?></strong><progress class="sd-goal-progress" max="<?= max(1,$target) ?>" value="<?= $target?min($actual,$target):0 ?>" aria-label="<?= $e($config['label']) ?>"></progress><small><?= $target?'Meta: '.$e($fmt($target,$kind)):'Meta não definida' ?><?= $achievement!==null&&$achievement>=100?' · Atingida':'' ?></small></article>
 <?php endforeach;?>
 </div>
 <details class="sd-details" <?= $input||!(int)$goal['revision']?'open':'' ?>><summary><i class="fa-solid fa-pen me-1"></i> Definir / editar metas</summary>
  <form class="sd-goal-form" method="post" action="<?= $url('admin/dashboard-estrategico/metas/salvar') ?>">
   <input type="hidden" name="_csrf" value="<?= $e(Csrf::token()) ?>"><input type="hidden" name="month_start" value="<?= $e($goal['month_start']) ?>"><input type="hidden" name="revision" value="<?= (int)$goal['revision'] ?>">
   <?php foreach(Strategy::GOALS as $key=>$config):$v=$input[$key]??($config['money']?Proposal::decimal((int)$goal[$key]):(string)$goal[$key]);?>
   <label><?= $e($config['label']) ?><?= $config['money']?' (R$)':'' ?><input class="form-control" name="<?= $e($key) ?>" <?= $config['money']?'inputmode="decimal" maxlength="15"':'type="number" min="0" max="1000000" step="1"' ?> value="<?= $e($v) ?>"></label>
   <?php endforeach;?>
   <button class="btn btn-primary" type="submit">Salvar metas</button>
  </form>
  <p class="sd-muted small mt-2 mb-0">Zero deixa o indicador sem meta. Metas são compartilhadas pela administração.<?php if($goal['updated_at']):?> Última atualização: <?= $e(Lead::dateTime($goal['updated_at'])) ?><?= $goal['updated_name']?' · '.$e($goal['updated_name']):'' ?>.<?php endif;?></p>
 </details>
 <?php endif;?>
</section>
<div class="sd-group-label"><h2>Desempenho comercial</h2><span>Período filtrado</span></div>
<div class="sd-grid">
 <section class="pm-card sd-section"><?php $sectionTop('Leads por canal de aquisição','Central de Leads','admin/leads');?><?php $breakdown($sourceRows,'Nenhum lead recebido no período.');?></section>
 <section class="pm-card sd-section"><?php $sectionTop('Situação atual dos leads captados','Ver leads','admin/leads');?><?php if($results['leads']):$breakdown($leadRows,'');else:?><p class="sd-empty">Nenhum lead captado no período.</p><?php endif;?><p class="sd-note mb-0">Conversão entre leads já encerrados: <strong><?= $pct($results['lead_win_rate']) ?></strong> (<?= $num($results['won']) ?> ganhos / <?= $num($results['won']+$results['lost']) ?> encerrados). A situação é a atual dessa coorte.</p></section>
</div>
<div class="sd-grid">
 <section class="pm-card sd-section"><?php $sectionTop('Propostas e novos negócios','Propostas','admin/propostas');?>
  <div class="sd-mini-grid">
   <?php foreach([['Criadas',$results['proposals_created']],['Enviadas',$results['sent']],['Aceitas',$results['accepted']],['Recusadas',$results['rejected']],['Novos clientes',$results['clients_new']],['Contratos ativados',$results['contracts_activated']]] as [$label,$value]):?><div class="sd-mini"><span><?= $e($label) ?></span><strong><?= $num($value) ?></strong></div><?php endforeach;?>
  </div><p class="sd-note mb-0">Cada evento é contado pela sua própria data. Taxa de aceitação = aceitas ÷ respostas (aceitas + recusadas), não propostas criadas.</p>
 </section>
 <section class="pm-card sd-section"><?php $sectionTop('Serviços mais negociados','Catálogo comercial','admin/catalogo-comercial');?>
  <?php if(!$results['top_catalog']):?><p class="sd-empty">Nenhuma proposta aceita com item do catálogo no período.</p><?php else:?><div class="sd-ranking"><?php foreach($results['top_catalog'] as $i=>$r):?><a href="<?= $url('admin/catalogo-comercial/item?id='.(int)$r['id']) ?>"><span class="sd-rank"><?= $i+1 ?></span><span class="sd-rank-name"><strong><?= $e($r['title']) ?></strong><small><?= $num($r['proposals']) ?> proposta(s)</small></span><strong><?= $money($r['cents']) ?></strong></a><?php endforeach;?></div><?php endif;?>
  <p class="sd-note">Até 8 itens vinculados a propostas aceitas, pelo valor dos itens antes dos descontos gerais. Nome atual do catálogo; valores negociados preservados.</p>
  <div class="sd-estimate"><span>Margem bruta estimada</span><strong><?= $pct($results['margin']['rate']) ?></strong><small><?= $num($results['margin']['n']) ?> de <?= $num($results['accepted']) ?> propostas aceitas com todos os itens vinculados. Custos de referência: <?= $money($results['margin']['cost']) ?>.</small></div>
 </section>
</div>
<div class="sd-group-label"><h2>Situação atual da empresa</h2><span><?= $date($snapshot['date']) ?> · independente do filtro</span></div>
<div class="sd-grid">
 <section class="pm-card sd-section"><?php $sectionTop('Carteira financeira','Financeiro','admin/financeiro/visao');?>
 <?php $cardsMini([['A receber',$snapshot['receivables']['outstanding'],'money','admin/financeiro?status=outstanding'],['A pagar',$snapshot['payables']['outstanding'],'money','admin/financeiro/despesas?status=outstanding'],['Recebíveis vencidos',$snapshot['receivables']['overdue'],'money','admin/financeiro?status=overdue'],['Pagáveis vencidos',$snapshot['payables']['overdue'],'money','admin/financeiro/despesas?status=overdue']]);?>
 <div class="sd-estimate"><span>Saldo vencido / saldo a receber</span><strong><?= $pct($snapshot['overdue_rate']) ?></strong><small>Representa a parcela do saldo de recebíveis atualmente em atraso.</small></div>
 </section>
 <section class="pm-card sd-section"><?php $sectionTop('Carteira comercial','Clientes e contratos','admin/clientes');?>
 <?php $cardsMini([['Clientes ativos',$snapshot['clients']['active'],'count','admin/clientes?status=active'],['Contratos vigentes',$snapshot['contracts']['active'],'count','admin/contratos?status=active'],['Propostas aguardando resposta',$snapshot['pipeline']['n'],'count','admin/propostas?status=sent'],['Valor em negociação',$snapshot['pipeline']['cents'],'money','admin/propostas?status=sent'],['Retornos comerciais pendentes',$snapshot['leads']['due'],'count','admin/leads?return=due'],['Contratos vencendo em 30 dias',$snapshot['contracts']['due'],'count','admin/contratos?status=due'],['Contratos vencidos',$snapshot['contracts']['expired']??0,'count','admin/contratos?status=expired']]);?>
 <p class="sd-note mb-0">O valor em negociação inclui somente propostas enviadas ainda dentro da validade.</p>
 </section>
</div>
<div class="sd-grid">
 <section class="pm-card sd-section"><?php $sectionTop('Receita recorrente estimada','Serviços e renovações','admin/servicos');?>
 <div class="sd-recurring"><div><small>MRR · Receita mensal</small><strong class="sd-positive"><?= $money($snapshot['recurring']['mrr']) ?></strong></div><div><small>ARR · Projeção anual</small><strong><?= $money($snapshot['recurring']['arr']) ?></strong></div><div><small>Custo mensal estimado</small><strong><?= $money($snapshot['recurring']['cost_month']) ?></strong></div><div><small>Margem bruta mensal estimada</small><strong><?= $money($snapshot['recurring']['mrr']-$snapshot['recurring']['cost_month']) ?></strong></div></div>
 <?php $breakdown($recRows,'Nenhum serviço recorrente ativo elegível.');?>
 <p class="sd-note mb-0">Projeções da carteira ativa do Bloco 21, não receitas realizadas. Renovação registrada no período filtrado: <?= $num($results['renewals']) ?>.</p>
 </section>
 <section class="pm-card sd-section"><?php $sectionTop('Projetos e entregas','Projetos operacionais','admin/projetos-operacionais');?>
 <?php $cardsMini([['Planejados',$snapshot['projects']['planned'],'count','admin/projetos-operacionais?status=planned'],['Em andamento',$snapshot['projects']['in_progress'],'count','admin/projetos-operacionais?status=in_progress'],['Atrasados',$snapshot['projects']['overdue'],'count','admin/projetos-operacionais?status=overdue'],['Entregas em revisão',$snapshot['deliveries_review'],'count','admin/projetos-operacionais']]);?>
 <div class="sd-estimate"><span>Projetos concluídos no prazo · período</span><strong><?= $pct($results['on_time_rate']) ?></strong><small><?= $num($results['on_time']) ?> de <?= $num($results['deadline_projects']) ?> concluídos com prazo definido. Projetos sem prazo são excluídos.</small></div>
 </section>
</div>
<div class="sd-grid">
 <section class="pm-card sd-section"><?php $sectionTop('Atendimento ao cliente','Solicitações','admin/solicitacoes');?>
 <?php $cardsMini([['Em aberto',(int)$snapshot['support']['pending'],'count','admin/solicitacoes'],['Prazo vencido',(int)$snapshot['support']['overdue'],'count','admin/solicitacoes?status=overdue'],['Não lidas',(int)$snapshot['support']['unread'],'count','admin/solicitacoes?unread=1'],['Aguardando cliente',(int)$snapshot['support']['waiting_client'],'count','admin/solicitacoes?status=waiting_client']]);?>
 <p class="sd-note mb-0">Solicitações abertas no período selecionado: <?= $num($results['tickets_opened']) ?>.</p>
 </section>
 <section class="pm-card sd-section"><?php $sectionTop('Satisfação e catálogo','Avaliações','admin/avaliacoes');?>
 <div class="sd-review"><span class="sd-star"><i class="fa-solid fa-star" aria-hidden="true"></i></span><div><strong><?= $snapshot['reviews']['average']===null?'—':number_format($snapshot['reviews']['average'],1,',','.').' / 5' ?></strong><small><?= $num($snapshot['reviews']['n']) ?> avaliações com consentimento (inclusive não publicadas)</small></div></div>
 <?php $cardsMini([['Avaliações para moderar',$snapshot['reviews']['pending'],'count','admin/avaliacoes?status=pending'],['Itens comerciais ativos',$snapshot['catalog']['active'],'count','admin/catalogo-comercial?status=active'],['Itens abaixo do custo',$snapshot['catalog']['below_cost'],'count','admin/catalogo-comercial'],['Serviços ativos',$snapshot['recurring']['total'],'count','admin/servicos?status=active'],['Renovações próximas',$snapshot['recurring']['due'],'count','admin/servicos?status=due'],['Renovações atrasadas',$snapshot['recurring']['overdue'],'count','admin/servicos?status=overdue']]);?>
 </section>
</div>
<div class="sd-group-label"><h2>Prioridades de acompanhamento</h2><span>Prazos e agenda atuais</span></div>
<div class="sd-three">
 <section class="pm-card sd-section"><?php $sectionTop('Projetos atrasados','Ver projetos','admin/projetos-operacionais?status=overdue');?>
 <?php if(!$snapshot['late_projects']):?><p class="sd-empty">Nenhum projeto com prazo vencido.</p><?php endif;?>
 <div class="sd-alert-list"><?php foreach($snapshot['late_projects'] as $r):?><a href="<?= $url('admin/projeto-operacional?id='.(int)$r['id']) ?>"><span><strong><?= $e($r['title']) ?></strong><small>Prazo: <?= $e($date($r['due_date'])) ?></small></span><i class="fa-solid fa-triangle-exclamation sd-negative" aria-hidden="true"></i></a><?php endforeach;?></div>
 </section>
 <section class="pm-card sd-section"><?php $sectionTop('Renovações em até 30 dias','Ver serviços','admin/servicos');?>
 <?php if(!$snapshot['renewal_alerts']):?><p class="sd-empty">Nenhuma renovação próxima ou vencida.</p><?php endif;?>
 <div class="sd-alert-list"><?php foreach($snapshot['renewal_alerts'] as $r):?><a href="<?= $url('admin/servico?id='.(int)$r['id']) ?>"><span><strong><?= $e($r['title']) ?></strong><small class="<?= $r['next_due']<$snapshot['date']?'sd-negative':'' ?>"><?= $r['next_due']<$snapshot['date']?'Vencida: ':'Renovação: ' ?><?= $e($date($r['next_due'])) ?></small></span><i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i></a><?php endforeach;?></div>
 </section>
 <section class="pm-card sd-section"><?php $sectionTop('Agenda · próximos 7 dias','Ver agenda','admin/agenda');?>
 <?php if(!$snapshot['agenda']):?><p class="sd-empty">Nenhum compromisso agendado.</p><?php endif;?>
 <div class="sd-alert-list"><?php foreach($snapshot['agenda'] as $r):?><a href="<?= $url('admin/agenda/evento?id='.(int)$r['id']) ?>"><span><strong><?= $e($r['title']) ?></strong><small><?= $e($date(substr($r['starts_at'],0,10)).' às '.substr($r['starts_at'],11,5)) ?></small></span><i class="fa-regular fa-calendar" aria-hidden="true"></i></a><?php endforeach;?></div>
 </section>
</div>
</div>
<?php $content=ob_get_clean();require dirname(__DIR__).'/admin/layout.php';?>
