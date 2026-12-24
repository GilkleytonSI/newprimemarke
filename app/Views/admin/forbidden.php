<?php $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');$title='Acesso negado';$active='';ob_start();?>
<section class="pm-card"><h1 class="pm-heading">Acesso negado</h1><p class="pm-muted"><?= $esc($message??'Você não tem permissão para esta ação.') ?></p><a class="btn btn-primary" href="<?= $esc(base_url('admin')) ?>">Voltar ao painel</a></section>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
