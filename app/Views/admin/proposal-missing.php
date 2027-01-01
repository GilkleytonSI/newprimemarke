<?php $title='Proposta não encontrada';$active='proposals';ob_start();?>
<section class="pm-card"><h1 class="pm-heading">Proposta não encontrada</h1><p class="pm-muted">Confira a referência e o lead vinculado.</p><a class="btn btn-primary" href="<?= htmlspecialchars(base_url('admin/propostas'),ENT_QUOTES,'UTF-8') ?>">Voltar às propostas</a></section>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
