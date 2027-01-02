<?php require __DIR__.'/helpers.php';$title='Serviço indisponível';$active='services';ob_start();?>
<div class="sup"><section class="sup-card"><h1>Serviço não encontrado</h1><p>O serviço não está disponível para sua conta.</p><a class="sup-btn" href="<?= $url('servicos') ?>">Voltar aos serviços</a></section></div><?php $content=ob_get_clean();require $layout;?>
