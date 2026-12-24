<?php
use App\Core\{Csrf,Permissions};
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$title='Meu perfil';$active='profile';ob_start();
?>
<h1 class="pm-heading mb-2">Meu perfil</h1><p class="pm-muted mb-4">Atualize seus dados de acesso e sua senha.</p>
<?php if(!empty($error)):?><div class="alert alert-danger" role="alert"><?= $esc($error) ?></div><?php endif;?>
<form action="<?= $esc(base_url('admin/perfil/salvar')) ?>" method="post">
<input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>">
<section class="pm-card" style="max-width:760px"><div class="d-flex align-items-center gap-3 mb-4"><span class="pm-avatar"><i class="fa-solid fa-user"></i></span><div><div class="fw-bold"><?= $esc($user['name']) ?></div><span class="pm-muted small"><?= $esc(Permissions::ROLES[$user['role']]) ?></span></div></div>
<div class="row g-3"><div class="col-md-6"><label for="name" class="form-label">Nome *</label><input id="name" name="name" maxlength="120" class="form-control" autocomplete="name" required value="<?= $esc($user['name']) ?>"></div>
<div class="col-md-6"><label for="email" class="form-label">E-mail *</label><input id="email" name="email" type="email" maxlength="254" autocomplete="email" class="form-control" required value="<?= $esc($user['email']) ?>"></div>
<div class="col-12"><label for="current_password" class="form-label">Senha atual *</label><input id="current_password" name="current_password" type="password" class="form-control" autocomplete="current-password" required></div>
<div class="col-md-6"><label for="password" class="form-label">Nova senha (opcional)</label><input id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" class="form-control"></div>
<div class="col-md-6"><label for="password_confirmation" class="form-label">Confirmar nova senha</label><input id="password_confirmation" name="password_confirmation" type="password" maxlength="72" autocomplete="new-password" class="form-control"></div>
<div class="col-12"><p class="form-text mb-0">Use uma senha de pelo menos 8 caracteres. Você precisará entrar novamente depois de salvar.</p></div></div>
<div class="d-flex justify-content-end mt-4"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Salvar perfil</button></div></section>
</form>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
