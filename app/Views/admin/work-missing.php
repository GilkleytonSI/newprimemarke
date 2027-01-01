<?php $title='Registro não encontrado';$active='work';ob_start();?>
<section class="pm-card"><h1 class="h4">Registro não encontrado</h1><p class="pm-muted">O projeto ou arquivo não está disponível.</p><a class="btn btn-primary" href="<?= htmlspecialchars(base_url('admin/projetos-operacionais'),ENT_QUOTES,'UTF-8') ?>">Voltar aos projetos</a></section>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
