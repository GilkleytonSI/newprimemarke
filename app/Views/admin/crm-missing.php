<?php $title='Registro não encontrado';$active=$module;ob_start();?>
<section class="pm-card"><h1 class="h4">Registro não encontrado</h1><p class="pm-muted">O registro não existe ou não está disponível para esta operação.</p><a class="btn btn-primary" href="<?= htmlspecialchars(base_url($module==='clients'?'admin/clientes':'admin/contratos'),ENT_QUOTES,'UTF-8') ?>">Voltar à listagem</a></section>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
