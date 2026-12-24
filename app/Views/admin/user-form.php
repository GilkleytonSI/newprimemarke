<?php
use App\Core\{Csrf,Permissions};
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$v=static fn($key,$default='')=>$esc($user[$key]??$default);
$editing=!empty($user['id']);$title=$editing?'Editar usuário':'Novo usuário';$active='users';
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4"><div><h1 class="pm-heading mb-2"><?= $title ?></h1><p class="pm-muted mb-0"><?= $editing?'Atualize os dados, as permissões ou a senha da conta.':'Crie o acesso de um integrante da equipe.' ?></p></div><a href="<?= $esc(base_url('admin/usuarios')) ?>" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i>Voltar</a></div>
<?php if(!empty($error)):?><div class="alert alert-danger" role="alert"><?= $esc($error) ?></div><?php endif;?>
<form action="<?= $esc(base_url('admin/usuario/salvar')) ?>" method="post">
<input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>"><input type="hidden" name="id" value="<?= $editing?$v('id'):'' ?>">
<div class="row g-3"><div class="col-lg-7"><section class="pm-card h-100"><h2 class="h5 mb-4">Dados do usuário</h2><div class="row g-3">
<div class="col-12"><label class="form-label" for="name">Nome completo *</label><input id="name" name="name" maxlength="120" autocomplete="name" class="form-control" value="<?= $v('name') ?>" required></div>
<div class="col-12"><label class="form-label" for="email">E-mail *</label><input id="email" name="email" type="email" maxlength="254" autocomplete="email" class="form-control" value="<?= $v('email') ?>" required><div class="form-text">Será utilizado para entrar no painel.</div></div>
<div class="col-md-6"><label class="form-label" for="password"><?= $editing?'Nova senha (opcional)':'Senha *' ?></label><input id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" class="form-control" <?= $editing?'':'required' ?>><div class="form-text"><?= $editing?'Deixe em branco para manter a senha atual. ':' ' ?>Mínimo de 8 caracteres.</div></div>
<div class="col-md-6"><label class="form-label" for="password_confirmation">Confirmar senha<?= $editing?'':' *' ?></label><input id="password_confirmation" name="password_confirmation" type="password" maxlength="72" autocomplete="new-password" class="form-control" <?= $editing?'':'required' ?>></div>
</div></section></div>
<div class="col-lg-5"><section class="pm-card mb-3"><h2 class="h5 mb-4">Nível de acesso</h2><label class="form-label" for="role">Perfil *</label><select id="role" name="role" class="form-select mb-3" required><?php foreach(Permissions::ROLES as $key=>$label):?><option value="<?= $esc($key) ?>" <?= ($user['role']??'editor')===$key?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach;?></select>
<div class="form-check form-switch"><input type="checkbox" name="active" value="1" id="active" class="form-check-input" <?= ($user['active']??true)?'checked':'' ?>><label for="active" class="form-check-label">Conta ativa</label></div><p class="form-text mb-0">Desative a conta para revogar o acesso sem apagar o cadastro. Alterações invalidam as sessões anteriores.</p></section>
<section class="pm-card"><h2 class="h6 mb-3">Permissões dos perfis</h2><dl class="mb-0 small"><dt>Superadministrador</dt><dd class="pm-muted">Controle completo do conteúdo e dos usuários.</dd><dt>Administrador</dt><dd class="pm-muted">Publica, edita e exclui artigos e projetos.</dd><dt>Editor</dt><dd class="pm-muted mb-0">Consulta conteúdo e cria ou edita rascunhos.</dd></dl></section></div></div>
<div class="d-flex justify-content-end gap-2 mt-4"><a class="btn btn-outline-secondary" href="<?= $esc(base_url('admin/usuarios')) ?>">Cancelar</a><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Salvar usuário</button></div>
</form>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
