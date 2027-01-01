<?php
use App\Models\Client;
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$title='Clientes';$active='clients';ob_start();?>
<div class="pm-lead-heading mb-4"><div><h1 class="pm-heading">Clientes</h1><p class="pm-muted mb-0">Cadastros, contatos e histórico comercial.</p></div><a class="btn btn-primary" href="<?= $esc(base_url('admin/cliente')) ?>"><i class="fa-solid fa-plus me-1"></i> Novo cliente</a></div>
<?php if($flash):?><div class="alert alert-success"><?= $esc($flash['message']) ?></div><?php endif;?>
<div class="pm-lead-stats mb-3"><?php foreach([''=>'Total','active'=>'Ativos','inactive'=>'Inativos'] as $k=>$label):?><a class="pm-card pm-lead-stat" href="<?= $esc(base_url('admin/clientes?status='.$k)) ?>"><div><div class="small pm-muted"><?= $esc($label) ?></div><div class="pm-stat mt-2"><?= $k===''?array_sum($stats):$stats[$k] ?></div></div></a><?php endforeach;?></div>
<section class="pm-card">
<form class="pm-crm-filters mb-3" method="get" action="<?= $esc(base_url('admin/clientes')) ?>"><label>Buscar<input class="form-control" name="q" value="<?= $esc($q) ?>" placeholder="Nome, empresa, contato ou código"></label><label>Situação<select class="form-select" name="status"><option value="">Todas</option><?php foreach(Client::STATUSES as $k=>$label):?><option value="<?= $k ?>" <?= $status===$k?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach;?></select></label><button class="btn btn-primary">Filtrar</button><a class="btn btn-outline-secondary" href="<?= $esc(base_url('admin/clientes')) ?>">Limpar</a></form>
<div class="small pm-muted mb-2"><?= (int)$listing['total'] ?> cliente(s)</div>
<div class="pm-crm-row pm-crm-head small pm-muted"><span>Cliente</span><span>Contato</span><span>Situação</span><span>Ação</span></div>
<?php foreach($listing['items'] as $r):?><article class="pm-crm-row"><div><strong><?= $esc($r['name']) ?></strong><div class="small pm-muted"><?= $esc(Client::ref((int)$r['id']).' · '.$r['company']) ?></div></div><div class="small pm-crm-text"><?= $esc($r['email']??'') ?><div><?= $esc($r['phone']) ?></div></div><div><span class="pm-pill pm-crm-<?= $r['status'] ?>"><?= $esc(Client::STATUSES[$r['status']]) ?></span></div><div><a class="btn btn-outline-info btn-sm" href="<?= $esc(base_url('admin/cliente?id='.$r['id'])) ?>">Abrir</a></div></article><?php endforeach;?>
<?php if(!$listing['items']):?><div class="py-4 pm-muted">Nenhum cliente encontrado. Cadastre um cliente ou converta um lead.</div><?php endif;?>
<?php $paging=$listing;$pagePath='admin/clientes?'.http_build_query(['q'=>$q,'status'=>$status]).'&page=';require __DIR__.'/crm-pages.php';?></section>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
