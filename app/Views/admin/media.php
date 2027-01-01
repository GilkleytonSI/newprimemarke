<?php
use App\Core\{AdminAuth,Csrf,ImageUpload};
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$title='Biblioteca de mídia';$active='media';$canManage=AdminAuth::can('media.manage');
$pageUrl=static fn($n)=>base_url('admin/midias?'.http_build_query(['q'=>$q,'source'=>$source,'page'=>$n]));
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4"><div><h1 class="pm-heading mb-2">Biblioteca de mídia</h1><p class="pm-muted mb-0">Reutilize as imagens de artigos e projetos em um só lugar.</p></div><a class="btn btn-primary" href="<?= $esc(base_url('admin/midia')) ?>"><i class="fa-solid fa-plus me-1"></i>Adicionar imagem</a></div>
<?php if(!empty($flash)):?><div class="alert alert-<?= $flash['type']==='danger'?'danger':'success' ?>" role="status"><?= $esc($flash['message']) ?></div><?php endif;?>
<section class="pm-card mb-4"><form method="get" action="<?= $esc(base_url('admin/midias')) ?>" class="row g-2 align-items-end"><div class="col-md"><label class="form-label" for="q">Pesquisar</label><input id="q" name="q" maxlength="160" class="form-control" placeholder="Título, caminho ou descrição" value="<?= $esc($q) ?>"></div><div class="col-md-3"><label class="form-label" for="source">Origem</label><select id="source" name="source" class="form-select"><option value="">Todas</option><option value="local" <?= $source==='local'?'selected':'' ?>>Arquivo local</option><option value="external" <?= $source==='external'?'selected':'' ?>>URL externa</option></select></div><div class="col-auto"><button type="submit" class="btn btn-outline-secondary"><i class="fa-solid fa-filter me-1"></i>Filtrar</button></div><div class="col-auto"><a href="<?= $esc(base_url('admin/midias')) ?>" class="btn btn-outline-secondary">Limpar</a></div></form></section>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><span class="pm-muted small"><?= $total ?> imagem(ns)</span><?php if(!$canManage):?><span class="pm-muted small">Você pode adicionar imagens e reutilizá-las nos rascunhos.</span><?php endif;?></div>
<div class="pm-media-grid">
<?php foreach($items as $m):
 $url=ImageUpload::url($m['path']);$usage=(int)$m['articles_count']+(int)$m['projects_count']+(int)$m['settings_count'];?>
<article class="pm-card pm-media-card">
<a class="pm-media-image" href="<?= $esc($url) ?>" target="_blank" rel="noopener noreferrer" title="Abrir imagem"><img src="<?= $esc($url) ?>" alt="<?= $esc($m['alt_text']?:$m['title']) ?>" loading="lazy" referrerpolicy="no-referrer"></a>
<div class="pm-media-body">
<div class="d-flex flex-wrap align-items-center gap-2 mb-2"><span class="pm-pill <?= $m['source']==='local'?'pm-role-admin':'pm-role-editor' ?>"><?= $m['source']==='local'?'Local':'Externa' ?></span><span class="pm-pill <?= $usage?'pm-published':'pm-draft' ?>"><?= $usage?'Em uso · '.$usage:'Sem vínculo' ?></span></div>
<h2 class="h6 fw-bold pm-title mb-2"><?= $esc($m['title']) ?></h2>
<div class="pm-muted small mb-2"><?= $m['width']&&$m['height']?$esc($m['width'].' × '.$m['height'].' px'):'Dimensões não cadastradas' ?><?= $m['size_bytes']!==null?' · '.number_format((int)$m['size_bytes']/1024,0,',','.').' KB':'' ?></div>
<div class="pm-muted small mb-3"><?= (int)$m['articles_count'] ?> artigo(s) · <?= (int)$m['projects_count'] ?> projeto(s)<?php if((int)$m['settings_count']):?> · <?= (int)$m['settings_count'] ?> configuração(ões)<?php endif;?></div>
<div class="d-flex gap-2 flex-wrap align-items-center mt-auto">
<button class="btn btn-sm btn-outline-secondary" type="button" data-copy-url="<?= $esc($url) ?>" title="Copiar link"><i class="fa-solid fa-link me-1"></i>Copiar link</button>
<?php if($canManage):?><a class="btn btn-sm btn-outline-info" href="<?= $esc(base_url('admin/midia?id='.$m['id'])) ?>" title="Editar"><i class="fa-solid fa-pen"></i><span class="visually-hidden">Editar</span></a><?php if(!$usage):?><button type="button" class="btn btn-sm btn-outline-danger" data-delete-id="<?= (int)$m['id'] ?>" data-delete-title="<?= $esc($m['title']) ?>" title="Remover da biblioteca"><i class="fa-solid fa-trash"></i><span class="visually-hidden">Remover</span></button><?php endif;endif;?>
</div>
</div></article>
<?php endforeach;?>
</div>
<?php if(!$items):?><div class="pm-card text-center py-5 pm-muted"><i class="fa-regular fa-image fa-2x mb-3"></i><p class="mb-0">Nenhuma imagem encontrada.</p></div><?php endif;?>
<?php if($pages>1):?><nav class="pm-pagination d-flex gap-2 align-items-center justify-content-end mt-4" aria-label="Paginação"><?php if($page>1):?><a href="<?= $esc($pageUrl($page-1)) ?>">Anterior</a><?php endif;?><span>Página <?= $page ?> de <?= $pages ?></span><?php if($page<$pages):?><a href="<?= $esc($pageUrl($page+1)) ?>">Próxima</a><?php endif;?></nav><?php endif;?>
<div class="pm-muted small mt-3" aria-live="polite" id="copy-feedback"></div>
<?php if($canManage):?><dialog id="delete-dialog" class="pm-card text-light" style="max-width:min(450px,calc(100vw - 24px));margin:auto"><h2 class="h5">Remover imagem da biblioteca?</h2><p>Remover <strong id="delete-title"></strong> da biblioteca não apaga o arquivo original. Imagens em uso não podem ser removidas.</p><div class="d-flex justify-content-end gap-2"><button class="btn btn-outline-secondary" type="button" data-close-dialog>Cancelar</button><form method="post" action="<?= $esc(base_url('admin/midia/excluir')) ?>"><input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>"><input type="hidden" name="id" id="delete-id"><button class="btn btn-danger" type="submit">Remover</button></form></div></dialog><?php endif;?>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
