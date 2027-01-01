<?php $title='Solicitação não encontrada';$active='leads';ob_start();?>
<section class="pm-card"><h1 class="pm-heading">Solicitação não encontrada</h1><p class="pm-muted">O registro não existe ou foi excluído.</p><a class="btn btn-primary" href="<?= htmlspecialchars(base_url('admin/leads'),ENT_QUOTES,'UTF-8') ?>">Voltar à Central de Leads</a></section>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
