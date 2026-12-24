<?php $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');ob_start();?>
<section class="pm-card p-4 p-md-5">
<h1 class="h3 fw-bold mb-2">Acesso administrativo</h1>
<p class="pm-muted mb-4">Entre com sua conta para gerenciar a PrimeMarke.</p>
<?php if(!empty($flash)):?><div class="alert alert-success" role="status"><?= $esc($flash['message']) ?></div><?php endif;?>
<?php if(!empty($error)):?><div class="alert alert-danger" role="alert"><?= $esc($error) ?></div><?php endif;?>
<form action="<?= $esc(base_url('admin/login')) ?>" method="post">
<input type="hidden" name="_csrf" value="<?= $esc(\App\Core\Csrf::token()) ?>">
<label for="email" class="form-label">E-mail</label><input id="email" name="email" type="email" maxlength="254" autocomplete="username" class="form-control mb-3" value="<?= $esc($email??'') ?>" required>
<label for="password" class="form-label">Senha</label><input id="password" name="password" type="password" autocomplete="current-password" class="form-control mb-4" required>
<button class="btn btn-primary w-100" type="submit">Entrar <i class="fa-solid fa-arrow-right ms-1"></i></button></form>
<a class="pm-link small d-inline-block mt-4" href="<?= $esc(base_url()) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Voltar ao site</a>
</section>
<?php $content=ob_get_clean();$title='Login';require __DIR__.'/layout.php';?>
