<?php
use App\Models\Project;
use App\Core\Csrf;
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$v=static fn($k,$default='')=>$esc($project[$k]??$default);
$title=empty($project['id'])?'Novo projeto':'Editar projeto';$active='projects';$record=$project;
ob_start();
?>
<div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-4"><div><h1 class="pm-heading mb-1"><?= $title ?></h1><p class="pm-muted mb-0">Informações e imagem do projeto que serão exibidas no portfólio.</p></div><a href="<?= $esc(base_url('admin/projetos')) ?>" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i>Voltar</a></div>
<?php if($error):?><div class="alert alert-danger" role="alert"><?= $esc($error) ?></div><?php endif;?>
<form action="<?= $esc(base_url('admin/projeto/salvar')) ?>" method="post" enctype="multipart/form-data">
<input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>"><input type="hidden" name="id" value="<?= $v('id') ?>">
<div class="row g-3">
<div class="col-lg-8"><section class="pm-card"><h2 class="h5 mb-4">Informações do projeto</h2><div class="row g-3">
<div class="col-12"><label for="title" class="form-label">Título *</label><input id="title" class="form-control" name="title" maxlength="120" value="<?= $v('title') ?>" required></div>
<div class="col-12"><label for="description" class="form-label">Descrição *</label><textarea id="description" class="form-control" name="description" rows="6" maxlength="2000" required><?= $v('description') ?></textarea></div>
<div class="col-md-6"><label for="category" class="form-label">Categoria *</label><select id="category" name="category" class="form-select" required><?php foreach(\App\Models\Category::labels('project') as $key=>$label):?><option value="<?= $esc($key) ?>" <?= ($project['category']??'')===$key?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach;?></select></div>
<div class="col-md-6"><label for="type" class="form-label">Tipo de projeto</label><input id="type" name="type" class="form-control" maxlength="100" value="<?= $v('type') ?>" placeholder="Site institucional"></div>
<div class="col-12"><label for="technologies" class="form-label">Tecnologias</label><input id="technologies" name="technologies" class="form-control" maxlength="1500" value="<?= $esc(is_array($project['technologies']??null)?implode(', ',$project['technologies']):($project['technologies']??'')) ?>" placeholder="PHP, MySQL, JavaScript"><div class="form-text">Separe as tecnologias por vírgula.</div></div>
<div class="col-12"><label for="link" class="form-label">Link do projeto</label><input id="link" name="link" type="url" class="form-control" maxlength="2048" value="<?= $v('link') ?>" placeholder="https://..."></div>
</div></section></div>
<div class="col-lg-4"><section class="pm-card mb-3"><h2 class="h5 mb-3">Publicação</h2><label for="order" class="form-label">Ordem de exibição</label><input id="order" type="number" name="order" min="0" max="99999" class="form-control mb-3" value="<?= $v('order','999') ?>"><?php if(\App\Core\AdminAuth::can('content.publish')):?><div class="form-check form-switch"><input type="checkbox" class="form-check-input" name="published" id="published" value="1" <?= !empty($project['published'])?'checked':'' ?>><label class="form-check-label" for="published">Publicado no site</label></div><p class="small pm-muted mt-2 mb-0">Desative para salvar como rascunho.</p><?php else:?><span class="pm-pill pm-draft">Rascunho</span><p class="pm-muted small mt-2 mb-0">A publicação depende de um administrador.</p><?php endif;?></section>
<section class="pm-card"><h2 class="h5 mb-3">Imagens</h2><div class="row g-3"><?php require __DIR__.'/image-field.php';?></div></section></div>
</div><div class="d-flex justify-content-end gap-2 mt-4"><a class="btn btn-outline-secondary" href="<?= $esc(base_url('admin/projetos')) ?>">Cancelar</a><button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i>Salvar projeto</button></div>
</form>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
