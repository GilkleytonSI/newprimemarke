<?php
use App\Core\{Csrf,ImageUpload,AdminAuth};
use App\Models\Article;
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$isArticle=$kind==='article';$singular=$isArticle?'artigo':'projeto';$plural=$isArticle?'Artigos':'Projetos';$route=$isArticle?'admin/artigos':'admin/projetos';$formRoute=$isArticle?'admin/artigo':'admin/projeto';$active=$isArticle?'articles':'projects';$title=$isArticle?'Artigos':'Portfólio';
$mayPublish=AdminAuth::can('content.publish');$mayDelete=AdminAuth::can('content.delete');
$pageUrl=static fn($n)=>base_url($route.'?'.http_build_query(['q'=>$q,'category'=>$category,'status'=>$status,'page'=>$n]));
ob_start();
?>
<div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-4"><div><h1 class="pm-heading mb-1"><?= $esc($title) ?></h1><p class="pm-muted mb-0"><?= $isArticle?'Organize, edite e publique os conteúdos do blog.':'Cadastre e organize os projetos exibidos na página inicial.' ?></p></div><a class="btn btn-primary" href="<?= $esc(base_url($formRoute)) ?>"><i class="fa-solid fa-plus me-1"></i>Novo <?= $singular ?></a></div>
<?php if(!$mayPublish):?><div class="alert alert-info" role="status">Seu perfil pode criar e editar rascunhos. A publicação e a exclusão são realizadas por administradores.</div><?php endif;?>
<?php if(!empty($flash)):?><div class="alert alert-<?= $flash['type']==='danger'?'danger':'success' ?>" role="status"><?= $esc($flash['message']) ?></div><?php endif;?>
<section class="pm-card">
<form class="row g-2 align-items-end mb-4" method="get" action="<?= $esc(base_url($route)) ?>">
<div class="col-md"><label for="q" class="form-label">Pesquisar</label><input id="q" name="q" class="form-control" placeholder="Título ou descrição" value="<?= $esc($q) ?>"></div>
<div class="col-sm-6 col-md-3"><label for="category" class="form-label">Categoria</label><select id="category" class="form-select" name="category"><option value="">Todas</option><?php foreach($categories as $key=>$label):?><option value="<?= $esc($key) ?>" <?= $category===$key?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach;?></select></div>
<div class="col-sm-6 col-md-2"><label for="status" class="form-label">Status</label><select id="status" class="form-select" name="status"><option value="">Todos</option><option value="published" <?= $status==='published'?'selected':'' ?>>Publicado</option><option value="draft" <?= $status==='draft'?'selected':'' ?>>Rascunho</option></select></div>
<div class="col-auto"><button class="btn btn-outline-secondary" type="submit"><i class="fa-solid fa-filter me-1"></i>Filtrar</button></div><div class="col-auto"><a class="btn btn-outline-secondary" href="<?= $esc(base_url($route)) ?>">Limpar</a></div>
</form>
<div class="d-flex justify-content-between align-items-center mb-2"><span class="pm-muted small"><?= $total ?> registro(s)</span></div>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th scope="col"><?= $isArticle?'Artigo':'Projeto' ?></th><th scope="col">Categoria</th><th scope="col"><?= $isArticle?'Data':'Ordem' ?></th><th scope="col">Status</th><th scope="col">Ações</th></tr></thead><tbody>
<?php foreach($items as $item):$image=ImageUpload::url((string)($item['image']??''));$editable=$mayPublish||empty($item['published']);?>
<tr><td><div class="d-flex gap-3 align-items-center"><?php if($image!==''):?><img class="pm-cover" src="<?= $esc($image) ?>" alt="" loading="lazy"><?php else:?><span class="pm-cover"><i class="fa-solid <?= $isArticle?'fa-newspaper':'fa-laptop-code' ?> pm-muted"></i></span><?php endif;?><div class="pm-title"><?php if($editable):?><a class="pm-link fw-semibold" href="<?= $esc(base_url($formRoute.'?id='.rawurlencode($item['id']))) ?>"><?= $esc($item['title']) ?></a><?php else:?><span class="fw-semibold"><?= $esc($item['title']) ?></span><?php endif;?><?php if($isArticle&&!empty($item['featured'])):?><div class="small text-info"><i class="fa-solid fa-star me-1"></i>Destaque</div><?php endif;?></div></div></td><td><?= $esc($categories[$item['category']]??$item['category']) ?></td><td class="text-nowrap"><?= $esc($isArticle?Article::dateLabel($item['date']):$item['order']) ?></td><td><span class="pm-pill <?= !empty($item['published'])?'pm-published':'pm-draft' ?>"><?= !empty($item['published'])?'Publicado':'Rascunho' ?></span></td><td>
<div class="d-flex gap-1 flex-wrap">
<?php if(!empty($item['published'])&&$isArticle):?><a class="btn btn-sm btn-outline-secondary" href="<?= $esc(Article::url($item)) ?>" target="_blank" rel="noopener" aria-label="Abrir artigo" title="Abrir artigo"><i class="fa-solid fa-arrow-up-right-from-square"></i></a><?php endif;?>
<?php if($editable):?><a class="btn btn-sm btn-outline-info" href="<?= $esc(base_url($formRoute.'?id='.rawurlencode($item['id']))) ?>" title="Editar"><i class="fa-solid fa-pen"></i><span class="visually-hidden">Editar</span></a><?php elseif(!$isArticle):?><span class="pm-muted small">Somente leitura</span><?php endif;?>
<?php if($mayPublish):?><form method="post" action="<?= $esc(base_url($formRoute.'/status')) ?>"><input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>"><input type="hidden" name="id" value="<?= $esc($item['id']) ?>"><button type="submit" class="btn btn-sm btn-outline-warning" title="<?= !empty($item['published'])?'Despublicar':'Publicar' ?>"><i class="fa-solid <?= !empty($item['published'])?'fa-eye-slash':'fa-eye' ?>"></i><span class="visually-hidden"><?= !empty($item['published'])?'Despublicar':'Publicar' ?></span></button></form><?php endif;?>
<?php if($mayDelete):?><button class="btn btn-sm btn-outline-danger" type="button" data-delete-id="<?= $esc($item['id']) ?>" data-delete-title="<?= $esc($item['title']) ?>" title="Excluir"><i class="fa-solid fa-trash"></i><span class="visually-hidden">Excluir</span></button><?php endif;?>
</div></td></tr>
<?php endforeach;?>
<?php if(!$items):?><tr><td colspan="5" class="text-center pm-muted py-5">Nenhum <?= $singular ?> encontrado.</td></tr><?php endif;?>
</tbody></table></div>
<?php if($pages>1):?><nav class="pm-pagination d-flex gap-2 align-items-center justify-content-end mt-4" aria-label="Paginação"><?php if($page>1):?><a href="<?= $esc($pageUrl($page-1)) ?>">Anterior</a><?php endif;?><span>Página <?= $page ?> de <?= $pages ?></span><?php if($page<$pages):?><a href="<?= $esc($pageUrl($page+1)) ?>">Próxima</a><?php endif;?></nav><?php endif;?>
</section>
<?php if($mayDelete):?><dialog id="delete-dialog" class="pm-card text-light" style="max-width:min(450px,calc(100vw - 24px));margin:auto"><h2 class="h5">Confirmar exclusão</h2><p>Deseja excluir definitivamente <strong id="delete-title"></strong>?</p><div class="d-flex justify-content-end gap-2"><button class="btn btn-outline-secondary" type="button" data-close-dialog>Cancelar</button><form method="post" action="<?= $esc(base_url($formRoute.'/excluir')) ?>"><input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>"><input type="hidden" name="id" id="delete-id"><button class="btn btn-danger" type="submit">Excluir</button></form></div></dialog><?php endif;?>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
