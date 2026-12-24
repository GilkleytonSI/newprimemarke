<?php
use App\Models\{Article,Project};
use App\Core\AdminAuth;
$mayPublish=AdminAuth::can('content.publish');
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$publishedArticles=count(array_filter($articles,static fn($a)=>!empty($a['published'])));
$publishedProjects=count(array_filter($projects,static fn($p)=>!empty($p['published'])));
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
<div><h1 class="pm-heading mb-2">Visão geral</h1><p class="pm-muted mb-0">Gerencie o conteúdo publicado no site PrimeMarke.</p></div>
<div class="d-flex gap-2 flex-wrap"><a class="btn btn-outline-secondary" href="<?= $esc(base_url('admin/projeto')) ?>"><i class="fa-solid fa-plus me-1"></i>Novo projeto</a><a class="btn btn-primary" href="<?= $esc(base_url('admin/artigo')) ?>"><i class="fa-solid fa-plus me-1"></i>Novo artigo</a></div></div>
<?php if(AdminAuth::can('users.manage')):?><a class="btn btn-outline-info mb-3" href="<?= $esc(base_url('admin/usuarios')) ?>"><i class="fa-solid fa-users me-2"></i>Gerenciar usuários</a><?php endif;?>
<?php if(!$mayPublish):?><div class="alert alert-info">Você pode preparar rascunhos para revisão de um administrador.</div><?php endif;?>
<?php if(!empty($flash)):?><div class="alert alert-<?= $flash['type']==='danger'?'danger':'success' ?>" role="status"><?= $esc($flash['message']) ?></div><?php endif;?>
<div class="row g-3 mb-4">
<?php foreach([['Artigos publicados',$publishedArticles,'fa-newspaper',count($articles)-$publishedArticles] ,['Projetos publicados',$publishedProjects,'fa-briefcase',count($projects)-$publishedProjects]] as $stat):?>
<div class="col-md-6"><div class="pm-card d-flex gap-3 justify-content-between align-items-center"><div><div class="pm-muted small mb-2"><?= $esc($stat[0]) ?></div><div class="pm-stat"><?= $esc($stat[1]) ?></div><div class="small pm-muted mt-2"><?= $esc($stat[3]) ?> rascunho(s)</div></div><span class="pm-stat-icon"><i class="fa-solid <?= $esc($stat[2]) ?>"></i></span></div></div>
<?php endforeach;?>
</div>
<div class="row g-3">
<?php foreach([['Artigos recentes','admin/artigos','admin/artigo',$articles,Article::CATEGORIES],['Projetos do portfólio','admin/projetos','admin/projeto',$projects,Project::CATEGORIES]] as $group):?>
<div class="col-xl-6"><section class="pm-card h-100"><div class="d-flex justify-content-between align-items-center mb-3 gap-2"><h2 class="h5 mb-0"><?= $esc($group[0]) ?></h2><a class="pm-link small" href="<?= $esc(base_url($group[1])) ?>">Ver todos <i class="fa-solid fa-arrow-right ms-1"></i></a></div>
<?php if(!$group[3]):?><p class="pm-muted small mb-0">Nenhum registro cadastrado.</p><?php endif;?>
<?php foreach(array_slice($group[3],0,5) as $row):?>
<div class="d-flex align-items-center justify-content-between gap-2 border-bottom border-secondary-subtle py-3"><div class="min-w-0"><?php if($mayPublish||empty($row['published'])):?><a class="pm-link fw-semibold" href="<?= $esc(base_url($group[2].'?id='.rawurlencode($row['id']))) ?>"><?= $esc($row['title']) ?></a><?php else:?><span class="fw-semibold"><?= $esc($row['title']) ?></span><?php endif;?><div class="pm-muted small"><?= $esc($group[4][$row['category']]??$row['category']) ?></div></div><span class="pm-pill <?= !empty($row['published'])?'pm-published':'pm-draft' ?>"><?= !empty($row['published'])?'Publicado':'Rascunho' ?></span></div>
<?php endforeach;?></section></div>
<?php endforeach;?>
</div>
<?php $content=ob_get_clean();$title='Visão geral';$active='dashboard';require __DIR__.'/layout.php'; ?>
