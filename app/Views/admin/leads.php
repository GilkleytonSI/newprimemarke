<?php
use App\Models\Lead;
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$title='Central de Leads';$active='leads';
$link=static fn(array $params=[])=>base_url('admin/leads'.($params?'?'.http_build_query($params):''));
$filterParams=array_filter($filters,static fn($v)=>$v!=='');
$counts=$summary['statuses'];
$cards=[['total','Todos os leads',$summary['total'],'fa-address-book',[]],['new','Novos',$counts['new'],'fa-inbox',['status'=>'new']],['contacting','Em atendimento',$counts['contacting'],'fa-comments',['status'=>'contacting']],['quoted','Orçamentos enviados',$counts['quoted'],'fa-file-invoice',['status'=>'quoted']],['won','Convertidos',$counts['won'],'fa-circle-check',['status'=>'won']],['due','Retornos pendentes',$summary['due'],'fa-calendar-day',['return'=>'due']]];
ob_start();
?>
<div class="pm-lead-heading mb-4">
 <div><h1 class="pm-heading mb-2">Central de Leads</h1><p class="pm-muted mb-0">Acompanhe solicitações de orçamento, oportunidades e retornos.</p></div>
 <a href="<?= $esc(base_url('admin/lead')) ?>" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i> Nova solicitação</a>
</div>
<?php if($flash):?><div class="alert alert-<?= $flash['type']==='danger'?'danger':'success' ?>" role="status"><?= $esc($flash['message']) ?></div><?php endif;?>
<section class="pm-lead-stats mb-4" aria-label="Indicadores de atendimento">
<?php foreach($cards as [$key,$label,$count,$icon,$params]):?>
<a class="pm-card pm-lead-stat <?= $key==='due'&&$count>0?'pm-lead-alert':'' ?>" href="<?= $esc($link($params)) ?>"><div><span class="pm-muted small"><?= $esc($label) ?></span><div class="pm-stat mt-2"><?= $esc($count) ?></div></div><span class="pm-stat-icon"><i class="fa-solid <?= $esc($icon) ?>" aria-hidden="true"></i></span></a>
<?php endforeach;?>
</section>
<section class="pm-card mb-4" aria-label="Filtros">
<form method="get" action="<?= $esc($link()) ?>">
<div class="pm-lead-filters">
 <div class="pm-lead-search"><label for="lead-q" class="form-label">Buscar solicitação</label><input id="lead-q" class="form-control" name="q" value="<?= $esc($filters['q']) ?>" maxlength="180" placeholder="Nome, e-mail, serviço ou código PM-..."></div>
 <?php foreach(['status'=>['Status',Lead::STATUSES],'source'=>['Origem',Lead::SOURCES],'priority'=>['Prioridade',Lead::PRIORITIES],'return'=>['Retorno',['due'=>'Vencidos e hoje','today'=>'Hoje','overdue'=>'Vencidos','future'=>'Próximos']]] as $key=>[$label,$choices]):?>
 <div><label for="filter-<?= $esc($key) ?>" class="form-label"><?= $esc($label) ?></label><select class="form-select" name="<?= $esc($key) ?>" id="filter-<?= $esc($key) ?>"><option value="">Todos</option><?php foreach($choices as $v=>$label):?><option value="<?= $esc($v) ?>" <?= $filters[$key]===$v?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach;?></select></div>
 <?php endforeach;?>
 <div><label for="filter-owner" class="form-label">Responsável</label><select class="form-select" id="filter-owner" name="owner"><option value="">Todos</option><option value="none" <?= $filters['owner']==='none'?'selected':'' ?>>Sem responsável</option><?php foreach($owners as $u):?><option value="<?= (int)$u['id'] ?>" <?= $filters['owner']===(string)$u['id']?'selected':'' ?>><?= $esc($u['name'].(!Lead::eligible($u)?' (indisponível)':'')) ?></option><?php endforeach;?></select></div>
 <div class="pm-lead-filter-actions"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-filter me-1"></i> Filtrar</button><a href="<?= $esc($link()) ?>" class="btn btn-outline-secondary">Limpar</a></div>
</div>
</form>
</section>
<section class="pm-card" aria-label="Solicitações de orçamento">
<div class="pm-lead-heading mb-3"><h2 class="h5 mb-0">Solicitações <span class="pm-muted small"><?= (int)$listing['total'] ?></span></h2><span class="small pm-muted">Mais recentes primeiro</span></div>
<?php if(!$listing['items']):?><p class="pm-muted mb-0 py-4 text-center">Nenhuma solicitação encontrada. <?= $filters===array_fill_keys(array_keys($filters),'')?'Os contatos recebidos pelo site aparecerão aqui.':'Tente outros filtros.' ?></p><?php else:?>
<div class="pm-lead-table">
<div class="pm-lead-row pm-lead-table-head"><span>Solicitação</span><span>Etapa / prioridade</span><span>Origem / responsável</span><span>Próximo retorno</span><span>Ação</span></div>
<?php foreach($listing['items'] as $item):
 $due=$item['follow_up'];$late=$due!==null&&$due<=Lead::today()&&!Lead::closed($item['status']);$url=base_url('admin/lead?id='.(int)$item['id']);
?>
<article class="pm-lead-row">
 <div class="min-w-0"><a class="pm-link fw-semibold" href="<?= $esc($url) ?>"><?= $esc($item['name']) ?></a><div class="pm-muted small"><?= $esc(Lead::reference((int)$item['id'])) ?> · <?= $esc(Lead::dateTime($item['created_at'])) ?></div><?php if($item['service']!==''):?><div class="small mt-1"><?= $esc($item['service']) ?></div><?php endif;?><?php if($item['company']!==''):?><div class="small pm-muted"><?= $esc($item['company']) ?></div><?php endif;?></div>
 <div class="min-w-0"><span class="pm-pill pm-lead-status-<?= $esc($item['status']) ?>"><?= $esc(Lead::STATUSES[$item['status']]) ?></span><div class="small mt-1 <?= $item['priority']==='high'?'pm-lead-warn':'pm-muted' ?>">Prioridade <?= $esc(Lead::PRIORITIES[$item['priority']]) ?></div></div>
 <div class="min-w-0"><div class="small"><?= $esc(Lead::SOURCES[$item['source']]) ?></div><div class="pm-muted small"><?= $esc($item['owner_name']??'Sem responsável') ?><?= $item['owner_name']!==null&&!Lead::eligible(['active'=>$item['owner_active'],'role'=>$item['owner_role']])?' (indisponível)':'' ?></div></div>
 <div class="small <?= $late?'pm-lead-warn':'pm-muted' ?>"><?= $esc(Lead::date($due)) ?><?php if($late):?><div><?= $due===Lead::today()?'Hoje':'Em atraso' ?></div><?php endif;?></div>
 <div><a href="<?= $esc($url) ?>" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-right me-1" aria-hidden="true"></i> Abrir</a></div>
</article>
<?php endforeach;?>
</div>
<?php endif;?>
<?php if($listing['pages']>1):?><nav class="pm-pagination pm-lead-pages mt-4" aria-label="Paginação de solicitações">
<?php if($listing['page']>1):?><a href="<?= $esc($link($filterParams+['page'=>$listing['page']-1])) ?>">Anterior</a><?php endif;?>
<span>Página <?= (int)$listing['page'] ?> de <?= (int)$listing['pages'] ?></span>
<?php if($listing['page']<$listing['pages']):?><a href="<?= $esc($link($filterParams+['page'=>$listing['page']+1])) ?>">Próxima</a><?php endif;?></nav><?php endif;?>
</section>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
