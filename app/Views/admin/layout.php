<?php
$title=$title??'Painel'; $content=$content??''; $active=$active??'dashboard';
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$logged=\App\Core\AdminAuth::logged();
$account=\App\Core\AdminAuth::user();
$siteName=\App\Models\SiteSettings::get('brand_name');
$siteLogo=\App\Models\SiteSettings::image('logo');
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $esc($title) ?> | <?= $esc($siteName) ?> Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="<?= $esc(base_url('public/assets/css/admin.css')) ?>">
<link rel="stylesheet" href="<?= $esc(base_url('public/assets/css/support.css')) ?>">
<link rel="stylesheet" href="<?= $esc(base_url('public/assets/css/notifications.css')) ?>">
<link rel="stylesheet" href="<?= $esc(base_url('public/assets/css/agenda.css')) ?>">
<link rel="stylesheet" href="<?= $esc(base_url('public/assets/css/services.css')) ?>">
<link rel="stylesheet" href="<?= $esc(base_url('public/assets/css/commercial.css')) ?>">
<?php if($active==='strategy'):?><link rel="stylesheet" href="<?= $esc(base_url('public/assets/css/strategic.css')) ?>"><?php endif;?>
<?php if($active==='reports'):?><link rel="stylesheet" href="<?= $esc(base_url('public/assets/css/reports.css')) ?>"><?php endif;?>
</head>
<body>
<?php if($logged):?>
<div class="pm-shell">
<aside class="pm-sidebar">
<a class="pm-brand" href="<?= $esc(base_url('admin')) ?>"><span class="pm-brand-icon"><?php if($siteLogo!==''):?><img class="pm-admin-logo" src="<?= $esc($siteLogo) ?>" alt=""><?php else:?><i class="fa-solid fa-rocket"></i><?php endif;?></span><span class="pm-brand-name"><?= $esc($siteName) ?><small class="d-block pm-muted fw-normal" style="font-size:.72rem;letter-spacing:0">Administração</small></span></a>
<nav class="nav flex-column gap-1" aria-label="Menu administrativo">
<?php
$navItems=\App\Core\AdminAuth::can('strategy.manage')?['strategy'=>['admin/dashboard-estrategico','fa-chart-line','Dashboard estratégico'],'dashboard'=>['admin/conteudo','fa-gauge','Visão geral']]:['dashboard'=>['admin','fa-gauge','Visão geral']];
if (\App\Core\AdminAuth::can('reports.manage')) $navItems['reports']=['admin/relatorios','fa-chart-pie','Relatórios gerenciais'];
$navItems+=['articles'=>['admin/artigos','fa-newspaper','Artigos'],'projects'=>['admin/projetos','fa-briefcase','Portfólio']];
if (\App\Core\AdminAuth::can('leads.manage')) $navItems['leads']=['admin/leads','fa-address-book','Central de Leads'];
if (\App\Core\AdminAuth::can('commercial.manage')) $navItems['commercial']=['admin/catalogo-comercial','fa-boxes-stacked','Catálogo comercial'];
if (\App\Core\AdminAuth::can('proposals.manage')) $navItems['proposals']=['admin/propostas','fa-file-invoice-dollar','Propostas'];
if (\App\Core\AdminAuth::can('clients.manage')) $navItems['clients']=['admin/clientes','fa-users-viewfinder','Clientes'];
if (\App\Core\AdminAuth::can('contracts.manage')) $navItems['contracts']=['admin/contratos','fa-file-contract','Contratos'];
if (\App\Core\AdminAuth::can('work.manage')) $navItems['work']=['admin/projetos-operacionais','fa-list-check','Projetos e entregas'];
if (\App\Core\AdminAuth::can('agenda.manage')) $navItems['agenda']=['admin/agenda','fa-calendar-days','Agenda'];
if (\App\Core\AdminAuth::can('services.manage')) $navItems['services']=['admin/servicos','fa-arrows-rotate','Serviços e renovações'];
if (\App\Core\AdminAuth::can('finance.manage')) $navItems['finance']=['admin/financeiro/visao','fa-wallet','Financeiro'];
if (\App\Core\AdminAuth::can('support.manage')) $navItems['support']=['admin/solicitacoes','fa-comments','Solicitações'];
if (\App\Core\AdminAuth::can('testimonials.manage')) $navItems['testimonials']=['admin/avaliacoes','fa-star','Avaliações'];
if (\App\Core\AdminAuth::can('categories.manage')) $navItems['categories']=['admin/categorias','fa-tags','Categorias'];
if (\App\Core\AdminAuth::can('media.read')) $navItems['media']=['admin/midias','fa-images','Biblioteca de mídia'];
if (\App\Core\AdminAuth::can('settings.manage')) $navItems['settings']=['admin/configuracoes','fa-gear','Configurações'];
if (\App\Core\AdminAuth::can('users.manage')) $navItems['users']=['admin/usuarios','fa-users','Usuários'];
$navItems['notifications']=['admin/notificacoes','fa-bell','Notificações'];
$navItems['profile']=['admin/perfil','fa-user-circle','Meu perfil'];
foreach($navItems as $key=>$nav):?>
<a class="nav-link <?= $active===$key?'active':'' ?>" <?= $active===$key?'aria-current="page"':'' ?> href="<?= $esc(base_url($nav[0])) ?>"><i class="fa-solid <?= $esc($nav[1]) ?>"></i><?= $esc($nav[2]) ?><?php if($key==='support'&&($n=\App\Models\SupportTicket::unread(null))):?><span class="sup-nav-count"><?= $n ?></span><?php endif;?><?php if($key==='testimonials'&&($n=\App\Models\Testimonial::stats()['pending'])):?><span class="sup-nav-count"><?= (int)$n ?></span><?php endif;?></a>
<?php endforeach;?>
</nav>
<div class="pm-bottom mt-auto"><div class="pm-account mb-3"><div class="fw-semibold"><?= $esc($account['name']) ?></div><div class="pm-muted small"><?= $esc(\App\Core\Permissions::ROLES[$account['role']]??'') ?></div></div><a class="pm-link small" href="<?= $esc(base_url()) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square me-2"></i>Ver site público</a></div>
</aside>
<div class="pm-main">
<header class="pm-topbar"><div><div class="fw-semibold"><?= $esc($title) ?></div><div class="pm-muted small pm-account"><?= $esc($account['name']) ?> · <?= $esc(\App\Core\Permissions::ROLES[$account['role']]??'') ?></div></div><div class="d-flex gap-2 align-items-center"><?php $pmBellRoot='admin/notificacoes';require dirname(__DIR__).'/notifications/bell.php';?><a class="btn btn-outline-secondary btn-sm" href="<?= $esc(base_url()) ?>" target="_blank" rel="noopener">Ver site <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i></a><form action="<?= $esc(base_url('admin/logout')) ?>" method="post"><input type="hidden" name="_csrf" value="<?= $esc(\App\Core\Csrf::token()) ?>"><button class="btn btn-outline-secondary btn-sm" type="submit"><i class="fa-solid fa-right-from-bracket me-1"></i>Sair</button></form></div></header>
<main class="pm-content"><?= $content ?></main>
</div></div>
<?php else:?>
<main class="pm-login"><div class="container"><a class="pm-brand justify-content-center mb-4" href="<?= $esc(base_url()) ?>"><span class="pm-brand-icon"><?php if($siteLogo!==''):?><img class="pm-admin-logo" src="<?= $esc($siteLogo) ?>" alt=""><?php else:?><i class="fa-solid fa-rocket"></i><?php endif;?></span><span class="pm-brand-name"><?= $esc($siteName) ?></span></a><?= $content ?></div></main>
<?php endif;?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $esc(base_url('public/assets/js/admin.js')) ?>" defer></script>
<?php if($active==='reports'):?><script src="<?= $esc(base_url('public/assets/js/reports.js')) ?>" defer></script><?php endif;?>
<?php if($active==='strategy'):?><script src="<?= $esc(base_url('public/assets/js/strategic.js')) ?>" defer></script><?php endif;?>
<?php if($active==='commercial'):?><script src="<?= $esc(base_url('public/assets/js/commercial.js')) ?>" defer></script><?php endif;?>
<?php if($active==='proposals'):?><script src="<?= $esc(base_url('public/assets/js/proposal.js')) ?>" defer></script><?php endif;?>
<?php if($logged):?><script src="<?= $esc(base_url('public/assets/js/notifications.js')) ?>" defer></script><?php endif;?>
</body></html>
