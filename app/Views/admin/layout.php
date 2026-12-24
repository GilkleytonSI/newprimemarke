<?php
$title=$title??'Painel'; $content=$content??''; $active=$active??'dashboard';
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$logged=\App\Core\AdminAuth::logged();
$account=\App\Core\AdminAuth::user();
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $esc($title) ?> | PrimeMarke Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="<?= $esc(base_url('public/assets/css/admin.css')) ?>">
</head>
<body>
<?php if($logged):?>
<div class="pm-shell">
<aside class="pm-sidebar">
<a class="pm-brand" href="<?= $esc(base_url('admin')) ?>"><span class="pm-brand-icon"><i class="fa-solid fa-rocket"></i></span><span>PrimeMarke<small class="d-block pm-muted fw-normal" style="font-size:.72rem;letter-spacing:0">Administração</small></span></a>
<nav class="nav flex-column gap-1" aria-label="Menu administrativo">
<?php
$navItems=['dashboard'=>['admin','fa-gauge','Visão geral'],'articles'=>['admin/artigos','fa-newspaper','Artigos'],'projects'=>['admin/projetos','fa-briefcase','Portfólio']];
if (\App\Core\AdminAuth::can('users.manage')) $navItems['users']=['admin/usuarios','fa-users','Usuários'];
$navItems['profile']=['admin/perfil','fa-user-circle','Meu perfil'];
foreach($navItems as $key=>$nav):?>
<a class="nav-link <?= $active===$key?'active':'' ?>" <?= $active===$key?'aria-current="page"':'' ?> href="<?= $esc(base_url($nav[0])) ?>"><i class="fa-solid <?= $esc($nav[1]) ?>"></i><?= $esc($nav[2]) ?></a>
<?php endforeach;?>
</nav>
<div class="pm-bottom mt-auto"><div class="pm-account mb-3"><div class="fw-semibold"><?= $esc($account['name']) ?></div><div class="pm-muted small"><?= $esc(\App\Core\Permissions::ROLES[$account['role']]??'') ?></div></div><a class="pm-link small" href="<?= $esc(base_url()) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square me-2"></i>Ver site público</a></div>
</aside>
<div class="pm-main">
<header class="pm-topbar"><div><div class="fw-semibold"><?= $esc($title) ?></div><div class="pm-muted small pm-account"><?= $esc($account['name']) ?> · <?= $esc(\App\Core\Permissions::ROLES[$account['role']]??'') ?></div></div><div class="d-flex gap-2 align-items-center"><a class="btn btn-outline-secondary btn-sm" href="<?= $esc(base_url()) ?>" target="_blank" rel="noopener">Ver site <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i></a><form action="<?= $esc(base_url('admin/logout')) ?>" method="post"><input type="hidden" name="_csrf" value="<?= $esc(\App\Core\Csrf::token()) ?>"><button class="btn btn-outline-secondary btn-sm" type="submit"><i class="fa-solid fa-right-from-bracket me-1"></i>Sair</button></form></div></header>
<main class="pm-content"><?= $content ?></main>
</div></div>
<?php else:?>
<main class="pm-login"><div class="container"><a class="pm-brand justify-content-center mb-4" href="<?= $esc(base_url()) ?>"><span class="pm-brand-icon"><i class="fa-solid fa-rocket"></i></span>PrimeMarke</a><?= $content ?></div></main>
<?php endif;?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $esc(base_url('public/assets/js/admin.js')) ?>" defer></script>
</body></html>
