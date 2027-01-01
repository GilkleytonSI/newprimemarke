<?php
use App\Core\Csrf;
use App\Models\{Testimonial,Client,Lead};
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$title='Avaliações de clientes';$active='testimonials';ob_start();?>
<div class="pm-lead-heading mb-4"><div><h1 class="pm-heading">Avaliações de clientes</h1><p class="pm-muted mb-0">Analise os depoimentos enviados pelo Portal do Cliente e escolha quais serão publicados.</p></div><a class="btn btn-outline-info" href="<?= $esc(base_url()) ?>#depoimentos" target="_blank" rel="noopener">Ver no site <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i></a></div>
<?php if($flash):?><div class="alert alert-<?= !empty($flash['error'])?'danger':'success' ?>" role="<?= !empty($flash['error'])?'alert':'status' ?>"><?= $esc($flash['message']) ?></div><?php endif;?>
<div class="pm-lead-stats mb-4"><?php foreach([''=>'Total']+Testimonial::STATUSES as $key=>$label):?><a class="pm-card pm-lead-stat" href="<?= $esc(base_url('admin/avaliacoes?status='.$key)) ?>"><div><div class="small pm-muted"><?= $esc($label) ?></div><div class="pm-stat mt-2"><?= $key===''?array_sum($stats):$stats[$key] ?></div></div></a><?php endforeach;?></div>
<section class="pm-card mb-3">
 <form class="pm-crm-filters mb-3" method="get" action="<?= $esc(base_url('admin/avaliacoes')) ?>">
  <label>Buscar<input class="form-control" name="q" value="<?= $esc($q) ?>" placeholder="Cliente, nome público ou empresa"></label>
  <label>Situação<select class="form-select" name="status"><option value="">Todas</option><?php foreach(Testimonial::STATUSES as $key=>$label):?><option value="<?= $esc($key) ?>" <?= $status===$key?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach;?></select></label>
  <label>Nota<select class="form-select" name="rating"><option value="">Todas</option><?php for($n=5;$n>=1;$n--):?><option value="<?= $n ?>" <?= $rating===(string)$n?'selected':'' ?>><?= $n ?> estrela<?= $n===1?'':'s' ?></option><?php endfor;?></select></label>
  <button class="btn btn-primary">Filtrar</button><a class="btn btn-outline-secondary" href="<?= $esc(base_url('admin/avaliacoes')) ?>">Limpar</a>
 </form><div class="small pm-muted"><?= (int)$listing['total'] ?> avaliação(ões). Menor ordem aparece primeiro no site.</div>
</section>
<div class="review-admin-grid">
<?php foreach($listing['items'] as $r):?>
 <article class="pm-card review-admin-card">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2"><div><a class="pm-link small" href="<?= $esc(base_url('admin/cliente?id='.$r['client_id'])) ?>"><?= $esc(Client::ref((int)$r['client_id']).' · '.$r['client_name']) ?></a><div class="small pm-muted"><?= $esc($r['client_company']) ?></div></div><span class="review-state review-state-<?= $esc($r['status']) ?>"><?= $esc(Testimonial::STATUSES[$r['status']]) ?></span></div>
  <?php if($r['status']==='withdrawn'):?><p class="pm-muted mb-0">O cliente retirou a autorização. O conteúdo foi removido e não pode ser republicado.</p>
  <?php else:?>
   <div class="review-admin-preview"><div class="review-stars" aria-label="<?= (int)$r['rating'] ?> de 5 estrelas"><?= str_repeat('★',(int)$r['rating']) ?><span><?= str_repeat('☆',5-(int)$r['rating']) ?></span></div><p class="review-admin-text"><?= $esc($r['testimonial']) ?></p><div class="d-flex align-items-center gap-3"><div class="review-avatar" aria-hidden="true"><?= $esc(Testimonial::initials($r['public_name'])) ?></div><div class="review-admin-name"><strong><?= $esc($r['public_name']) ?></strong><?php if($r['public_company']!==''):?><div class="pm-muted small"><?= $esc($r['public_company']) ?></div><?php endif;?></div></div></div>
   <div class="small pm-muted">Enviado/atualizado: <?= $esc(Lead::dateTime($r['updated_at'])) ?><?php if($r['consented_at']):?> · Autorizado em <?= $esc(Lead::dateTime($r['consented_at'])) ?><?php endif;?></div>
   <form class="review-admin-actions" method="post" action="<?= $esc(base_url('admin/avaliacao/moderar')) ?>">
    <input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="revision" value="<?= (int)$r['revision'] ?>"><input type="hidden" name="q" value="<?= $esc($q) ?>"><input type="hidden" name="filter_status" value="<?= $esc($status) ?>"><input type="hidden" name="filter_rating" value="<?= $esc($rating) ?>"><input type="hidden" name="page" value="<?= (int)$listing['page'] ?>">
    <label class="small pm-muted">Ordem<input class="form-control form-control-sm" type="number" name="sort_order" min="0" max="9999" value="<?= (int)$r['sort_order'] ?>" required></label>
    <button type="submit" class="btn btn-primary btn-sm" name="action" value="publish"><i class="fa-solid fa-check me-1"></i><?= $r['status']==='published'?'Atualizar ordem':'Publicar no site' ?></button>
    <?php if($r['status']!=='hidden'):?><button type="submit" class="btn btn-outline-secondary btn-sm" name="action" value="hide" formnovalidate><i class="fa-regular fa-eye-slash me-1"></i>Ocultar</button><?php endif;?>
   </form>
  <?php endif;?>
 </article>
<?php endforeach;?>
</div>
<?php if(!$listing['items']):?><section class="pm-card text-center pm-muted py-5">Nenhuma avaliação encontrada.</section><?php endif;?>
<?php $paging=$listing;$pagePath='admin/avaliacoes?'.http_build_query(['q'=>$q,'status'=>$status,'rating'=>$rating]).'&page=';require __DIR__.'/crm-pages.php';?>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
