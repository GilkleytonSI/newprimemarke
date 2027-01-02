<?php
use App\Models\Client;
require __DIR__.'/helpers.php';$title='Novo serviço recorrente';$active='services';ob_start();?>
<div class="sup pm-services"><header class="sup-head"><div><a href="<?= $url('servicos') ?>">← Serviços</a><h1><?= $e($title) ?></h1><p>Selecione o cliente ativo para cadastrar um serviço.</p></div></header><?php $notices();?>
<section class="sup-card"><form class="sup-actions" method="get" action="<?= $url('servico/novo') ?>"><label>Pesquisar cliente<input name="q" maxlength="180" value="<?= $e($q) ?>"></label><button class="sup-btn">Pesquisar</button></form>
<?php foreach($clients['items'] as $c):?><a class="sup-ticket" href="<?= $url('servico/novo',['client_id'=>$c['id']]) ?>"><div><strong><?= $e($c['name']) ?></strong><p><?= $e($c['company']) ?></p></div><span><?= $e(Client::ref((int)$c['id'])) ?> ›</span></a><?php endforeach;?>
<?php if(!$clients['items']):?><p class="pm-srv-empty">Nenhum cliente ativo encontrado. <a href="<?= $e(base_url('admin/clientes')) ?>">Abrir clientes</a></p><?php endif;$pages($clients,'servico/novo',['q'=>$q]);?></section>
</div><?php $content=ob_get_clean();require $layout;?>
