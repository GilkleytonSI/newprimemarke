<?php
use App\Models\Article;
use App\Core\Csrf;
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$v=static fn($k,$default='')=>$esc($article[$k]??$default);
$title=empty($article['id'])?'Novo artigo':'Editar artigo';$active='articles';$record=$article;
ob_start();
?>
<div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-4"><div><h1 class="pm-heading mb-1"><?= $title ?></h1><p class="pm-muted mb-0">Crie uma publicação para o blog e a página inicial.</p></div><a href="<?= $esc(base_url('admin/artigos')) ?>" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i>Voltar</a></div>
<?php if($error):?><div class="alert alert-danger" role="alert"><?= $esc($error) ?></div><?php endif;?>
<form action="<?= $esc(base_url('admin/artigo/salvar')) ?>" method="post" enctype="multipart/form-data">
<input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>"><input type="hidden" name="id" value="<?= $v('id') ?>">
<div class="row g-3">
<div class="col-lg-8"><section class="pm-card"><h2 class="h5 mb-4">Conteúdo do artigo</h2><div class="row g-3">
<div class="col-12"><label for="title" class="form-label">Título *</label><input id="title" name="title" class="form-control" maxlength="180" value="<?= $v('title') ?>" required></div>
<div class="col-12"><label for="slug" class="form-label">Endereço (slug)</label><input id="slug" name="slug" class="form-control" maxlength="120" value="<?= $v('slug') ?>" placeholder="gerado a partir do título"><div class="form-text">Você pode deixar em branco para gerar automaticamente. Alterar o endereço de um artigo publicado muda seu link.</div></div>
<div class="col-12"><label for="summary" class="form-label">Resumo *</label><textarea id="summary" name="summary" class="form-control" maxlength="600" rows="3" required><?= $v('summary') ?></textarea><div class="form-text">Aparece nos cards e na descrição do artigo.</div></div>
<div class="col-12"><label for="article-content" class="form-label">Conteúdo completo *</label>
<div class="pm-toolbar mb-2" aria-label="Formatação de texto">
<button class="btn btn-sm btn-outline-secondary" type="button" data-insert="## " data-sample="Título da seção">Título de seção</button>
<button class="btn btn-sm btn-outline-secondary" type="button" data-insert="### " data-sample="Subtítulo">Subtítulo</button>
<button class="btn btn-sm btn-outline-secondary" type="button" data-insert="- " data-sample="Item da lista">Lista</button>
<button class="btn btn-sm btn-outline-secondary" type="button" data-insert="&gt; " data-sample="Citação">Citação</button>
</div><textarea id="article-content" name="content" class="form-control pm-editor" rows="14" maxlength="40000" required placeholder="Escreva o artigo..."><?= $v('content') ?></textarea>
<div class="form-text">Parágrafos separados por linhas em branco. Use ## para títulos, ### para subtítulos, - para listas e &gt; para citações. O sumário e o tempo de leitura são gerados automaticamente. HTML é exibido como texto, não executado.</div></div>
</div></section></div>
<div class="col-lg-4"><section class="pm-card mb-3"><h2 class="h5 mb-3">Publicação</h2><div class="row g-3">
<div class="col-12"><label for="category" class="form-label">Categoria *</label><select id="category" name="category" class="form-select" required><?php foreach(\App\Models\Category::labels('article') as $key=>$label):?><option value="<?= $esc($key) ?>" <?= ($article['category']??'')===$key?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach;?></select></div>
<div class="col-12"><label for="author" class="form-label">Autor *</label><input id="author" name="author" class="form-control" maxlength="100" value="<?= $v('author','PrimeMarke') ?>" required></div>
<div class="col-12"><label for="date" class="form-label">Data de publicação *</label><input id="date" name="date" type="date" class="form-control" value="<?= $v('date',date('Y-m-d')) ?>" required></div>
<?php if(\App\Core\AdminAuth::can('content.publish')):?><div class="col-12"><div class="form-check form-switch"><input type="checkbox" class="form-check-input" id="published" name="published" value="1" <?= !empty($article['published'])?'checked':'' ?>><label class="form-check-label" for="published">Publicado no site</label></div><div class="form-text">Desative para salvar como rascunho. A data é informativa, não agenda publicação.</div></div>
<div class="col-12"><div class="form-check form-switch"><input type="checkbox" class="form-check-input" id="featured" name="featured" value="1" <?= !empty($article['featured'])?'checked':'' ?>><label for="featured" class="form-check-label">Artigo em destaque</label></div><div class="form-text">Somente um artigo publicado fica em destaque.</div></div>
<?php else:?><div class="col-12"><span class="pm-pill pm-draft">Rascunho</span><p class="form-text mb-0">A publicação e o destaque dependem de um administrador.</p></div><?php endif;?>
<?php if(!empty($article['published'])&&!empty($article['slug'])):?><div class="col-12"><a class="pm-link small" target="_blank" rel="noopener" href="<?= $esc(Article::url($article)) ?>">Abrir artigo publicado <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i></a></div><?php endif;?>
</div></section>
<section class="pm-card"><h2 class="h5 mb-3">Imagem de capa</h2><div class="row g-3"><?php require __DIR__.'/image-field.php';?></div></section></div></div>
<div class="d-flex justify-content-end gap-2 mt-4"><a class="btn btn-outline-secondary" href="<?= $esc(base_url('admin/artigos')) ?>">Cancelar</a><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Salvar artigo</button></div>
</form>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
