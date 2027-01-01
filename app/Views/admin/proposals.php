<?php
use App\Models\{Proposal,Lead};
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$title='Propostas comerciais';$active='proposals';
$base=array_filter(['q'=>$q,'status'=>$status,'lead_id'=>$leadId],static fn($v)=>$v!==''&&$v!==0);
$link=static fn(array $p=[])=>base_url('admin/propostas'.($p?'?'.http_build_query($p):''));
ob_start();
?>
<div class="pm-lead-heading mb-4"><div><h1 class="pm-heading mb-2">Propostas comerciais</h1><p class="pm-muted mb-0">Gerencie os orçamentos e acompanhe as respostas dos clientes.</p></div><a href="<?= $esc(base_url('admin/proposta'.($leadId?'?lead_id='.$leadId:''))) ?>" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i> Nova proposta</a></div>
<?php if($flash):?><div class="alert alert-success" role="status"><?= $esc($flash['message']) ?></div><?php endif;?>
<section class="pm-lead-stats mb-4" aria-label="Indicadores gerais">
<?php foreach(['draft'=>'Rascunhos','sent'=>'Aguardando resposta','accepted'=>'Aceitas','rejected'=>'Recusadas','expired'=>'Vencidas','cancelled'=>'Canceladas'] as $key=>$label):?><a class="pm-card pm-lead-stat" href="<?= $esc($link(['status'=>$key])) ?>"><div><div class="pm-muted small"><?= $esc($label) ?></div><div class="pm-stat mt-2"><?= (int)$stats['counts'][$key] ?></div><div class="small mt-1"><?= $esc(Proposal::money($stats['totals'][$key])) ?></div></div></a><?php endforeach;?>
</section>
<section class="pm-card mb-4">
<form method="get" action="<?= $esc($link()) ?>" class="pm-lead-filters">
<?php if($leadId):?><input type="hidden" name="lead_id" value="<?= $leadId ?>"><?php endif;?>
<div class="pm-lead-search"><label for="proposal-q" class="form-label">Buscar proposta</label><input class="form-control" name="q" id="proposal-q" maxlength="180" value="<?= $esc($q) ?>" placeholder="Código, título ou cliente"></div>
<div><label class="form-label" for="proposal-status">Status</label><select id="proposal-status" name="status" class="form-select"><option value="">Todos</option><?php foreach(Proposal::STATUSES as $key=>$label):?><option value="<?= $esc($key) ?>" <?= $status===$key?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach;?></select></div>
<div class="pm-lead-filter-actions"><button class="btn btn-primary">Filtrar</button><a href="<?= $esc($link()) ?>" class="btn btn-outline-secondary">Limpar</a></div>
</form>
<?php if($leadId):?><p class="small pm-muted mt-3 mb-0">Filtrando pelo lead <?= $esc(Lead::reference($leadId)) ?>. <a class="pm-link" href="<?= $esc(base_url('admin/lead?id='.$leadId)) ?>">Ver lead</a></p><?php endif;?>
</section>
<section class="pm-card">
<div class="pm-lead-heading mb-3"><h2 class="h5 mb-0">Orçamentos <span class="pm-muted small"><?= (int)$listing['total'] ?></span></h2><span class="small pm-muted">Valores de propostas, não receitas</span></div>
<?php if(!$listing['items']):?><p class="text-center pm-muted py-4">Nenhuma proposta encontrada.</p><?php endif;?>
<div class="pm-proposal-list">
<div class="pm-proposal-list-row pm-lead-table-head"><span>Proposta / cliente</span><span>Status</span><span>Validade</span><span>Total</span><span>Ações</span></div>
<?php foreach($listing['items'] as $p):$stage=Proposal::effective($p);$id=(int)$p['id'];?>
<article class="pm-proposal-list-row"><div><a class="pm-link fw-semibold" href="<?= $esc(base_url('admin/proposta?id='.$id)) ?>"><?= $esc($p['title']) ?></a><div class="small pm-muted"><?= $esc(Proposal::ref($id)) ?> · <?= $esc($p['lead_name']) ?></div></div><div><span class="pm-pill pm-proposal-<?= $esc($stage) ?>"><?= $esc(Proposal::STATUSES[$stage]) ?></span></div><div class="small"><?= $esc(Lead::date($p['valid_until'])) ?></div><div class="fw-semibold"><?= $esc(Proposal::money((int)$p['total_cents'])) ?></div><div class="pm-proposal-actions"><a class="btn btn-outline-secondary btn-sm" href="<?= $esc(base_url('admin/proposta?id='.$id)) ?>">Abrir</a><a class="btn btn-outline-secondary btn-sm" href="<?= $esc(base_url('admin/proposta/pdf?id='.$id)) ?>" aria-label="Baixar PDF <?= $esc(Proposal::ref($id)) ?>"><i class="fa-solid fa-file-pdf"></i> PDF</a></div></article>
<?php endforeach;?>
</div>
<?php if($listing['pages']>1):?><nav class="pm-pagination pm-lead-pages mt-4" aria-label="Paginação"><?php if($listing['page']>1):?><a href="<?= $esc($link($base+['page'=>$listing['page']-1])) ?>">Anterior</a><?php endif;?><span>Página <?= (int)$listing['page'] ?> de <?= (int)$listing['pages'] ?></span><?php if($listing['page']<$listing['pages']):?><a href="<?= $esc($link($base+['page'=>$listing['page']+1])) ?>">Próxima</a><?php endif;?></nav><?php endif;?>
</section>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
