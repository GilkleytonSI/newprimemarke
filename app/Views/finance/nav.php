<?php if(empty($portal)):?>
<nav class="fin-nav" aria-label="Menu financeiro">
<?php foreach(['overview'=>['financeiro/visao','Visão financeira'],'receivable'=>['financeiro','Contas a receber'],'payable'=>['financeiro/despesas','Contas a pagar']] as $key=>[$path,$label]):?>
<a class="sup-btn <?= ($finTab??'receivable')===$key?'':'secondary' ?>" <?= ($finTab??'receivable')===$key?'aria-current="page"':'' ?> href="<?= $url($path) ?>"><?= $e($label) ?></a>
<?php endforeach;?>
</nav>
<?php endif;?>
