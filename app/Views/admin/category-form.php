<?php
use App\Core\Csrf;
use App\Models\Category;
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$v=static fn($key,$default='')=>$esc($record[$key]??$default);
$editing=!empty($record['id']);$title=$editing?'Editar categoria':'Nova categoria';$active='categories';
$kind=$record['kind']??'article';
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4"><div><h1 class="pm-heading mb-2"><?= $title ?></h1><p class="pm-muted mb-0">As alterações aparecem nos filtros públicos e nos formulários de conteúdo.</p></div><a class="btn btn-outline-secondary" href="<?= $esc(base_url('admin/categorias?kind='.$kind)) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Voltar</a></div>
<?php if($error):?><div class="alert alert-danger" role="alert"><?= $esc($error) ?></div><?php endif;?>
<form class="pm-card" style="max-width:900px" method="post" action="<?= $esc(base_url('admin/categoria/salvar')) ?>"><input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>"><input type="hidden" name="id" value="<?= $editing?$v('id'):'' ?>">
<div class="row g-3"><div class="col-md-6"><label for="kind" class="form-label">Módulo</label><?php if($editing):?><input type="hidden" name="kind" value="<?= $v('kind') ?>"><input id="kind" class="form-control" value="<?= $esc(Category::KINDS[$kind]??$kind) ?>" readonly><?php else:?><select id="kind" name="kind" class="form-select"><?php foreach(Category::KINDS as $key=>$label):?><option value="<?= $esc($key) ?>" <?= $kind===$key?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach;?></select><?php endif;?></div>
<div class="col-md-6"><label for="order" class="form-label">Ordem de exibição *</label><input id="order" name="sort_order" class="form-control" type="number" min="0" max="99999" required value="<?= $v('sort_order','999') ?>"><div class="form-text">Menores valores aparecem primeiro.</div></div>
<div class="col-12"><label for="name" class="form-label">Nome *</label><input id="name" name="name" maxlength="100" required class="form-control" placeholder="Ex.: E-commerce" value="<?= $v('name') ?>"></div>
<div class="col-12"><label for="slug" class="form-label">Identificador (slug)</label><input id="slug" name="slug" maxlength="40" class="form-control" value="<?= $v('slug') ?>" <?= $editing?'readonly':'placeholder="gerado automaticamente"' ?>><div class="form-text"><?= $editing?'O identificador permanece estável para manter os vínculos existentes.':'Opcional. Letras minúsculas, números e hífens. Não poderá ser alterado após o cadastro.' ?></div></div></div>
<div class="d-flex justify-content-end gap-2 mt-4"><a class="btn btn-outline-secondary" href="<?= $esc(base_url('admin/categorias?kind='.$kind)) ?>">Cancelar</a><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Salvar categoria</button></div></form>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
