<?php $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$title='Indisponível';ob_start();?>
<section class="portal-card portal-narrow"><h1>Registro indisponível</h1><p class="portal-muted">O projeto ou arquivo não está disponível para este acesso. Entre em contato com a equipe se precisar de ajuda.</p><a class="portal-button" href="<?= $esc(base_url('portal')) ?>">Voltar aos projetos</a></section>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
