<?php
use App\Models\Lead;
$title='Nova proposta';$active='proposals';$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');ob_start();
?>
<a class="pm-link small" href="<?= $esc(base_url('admin/propostas')) ?>">Voltar às propostas</a>
<h1 class="pm-heading mt-2 mb-3">Selecione o lead</h1>
<section class="pm-card mb-3"><form action="<?= $esc(base_url('admin/proposta')) ?>" method="get" class="pm-lead-filters"><div class="pm-lead-search"><label for="select-q" class="form-label">Buscar lead</label><input class="form-control" id="select-q" name="q" maxlength="180" value="<?= $esc($q) ?>" placeholder="Nome ou empresa"></div><div><button class="btn btn-primary">Buscar</button></div></form><p class="small pm-muted mt-2 mb-0">Exibindo até 50 leads mais recentes. Use a busca para localizar outros.</p></section>
<section class="pm-card"><?php if(!$leads):?><p class="pm-muted">Nenhum lead encontrado. Cadastre uma solicitação primeiro.</p><a class="btn btn-primary" href="<?= $esc(base_url('admin/lead')) ?>">Cadastrar lead</a><?php endif;?>
<?php foreach($leads as $lead):?><div class="pm-proposal-linked"><div><strong><?= $esc($lead['name']) ?></strong><div class="small pm-muted"><?= $esc(Lead::reference((int)$lead['id']).' · '.$lead['company'].' · '.$lead['service']) ?></div></div><a class="btn btn-outline-secondary btn-sm" href="<?= $esc(base_url('admin/proposta?lead_id='.(int)$lead['id'])) ?>">Selecionar</a></div><?php endforeach;?>
</section>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
