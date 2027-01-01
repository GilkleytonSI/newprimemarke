<?php if($paging['pages']>1):?>
<nav class="pm-lead-pages mt-3" aria-label="Paginação">
<?php if($paging['page']>1):?><a class="btn btn-outline-secondary btn-sm" href="<?= $esc(base_url($pagePath.($paging['page']-1))) ?>">Anterior</a><?php endif;?>
<span class="small pm-muted">Página <?= (int)$paging['page'] ?> de <?= (int)$paging['pages'] ?></span>
<?php if($paging['page']<$paging['pages']):?><a class="btn btn-outline-secondary btn-sm" href="<?= $esc(base_url($pagePath.($paging['page']+1))) ?>">Próxima</a><?php endif;?>
</nav>
<?php endif;?>
