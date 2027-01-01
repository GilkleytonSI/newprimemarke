<?php
use App\Core\{AdminAuth,Permissions};
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$me=AdminAuth::user()['id'];
$pageUrl=static fn($n)=>base_url('admin/usuarios?'.http_build_query(['q'=>$q,'role'=>$role,'status'=>$status,'page'=>$n]));
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
<div><h1 class="pm-heading mb-2">Usuários administrativos</h1><p class="pm-muted mb-0">Gerencie contas, perfis e acesso ao painel.</p></div>
<a href="<?= $esc(base_url('admin/usuario')) ?>" class="btn btn-primary"><i class="fa-solid fa-user-plus me-2"></i>Novo usuário</a></div>
<?php if(!empty($flash)):?><div class="alert alert-<?= $flash['type']==='danger'?'danger':'success' ?>" role="status"><?= $esc($flash['message']) ?></div><?php endif;?>
<section class="pm-card mb-3">
<form class="row g-2 mb-4 align-items-end" action="<?= $esc(base_url('admin/usuarios')) ?>" method="get">
<div class="col-md"><label class="form-label" for="q">Pesquisar</label><input id="q" name="q" maxlength="120" class="form-control" placeholder="Nome ou e-mail" value="<?= $esc($q) ?>"></div>
<div class="col-sm-6 col-md-3"><label class="form-label" for="role">Perfil</label><select id="role" name="role" class="form-select"><option value="">Todos</option><?php foreach(Permissions::ROLES as $key=>$label):?><option value="<?= $esc($key) ?>" <?= $role===$key?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach;?></select></div>
<div class="col-sm-6 col-md-2"><label class="form-label" for="status">Status</label><select name="status" id="status" class="form-select"><option value="">Todos</option><option value="active" <?= $status==='active'?'selected':'' ?>>Ativo</option><option value="inactive" <?= $status==='inactive'?'selected':'' ?>>Inativo</option></select></div>
<div class="col-auto"><button class="btn btn-outline-secondary"><i class="fa-solid fa-filter me-1"></i>Filtrar</button></div><div class="col-auto"><a class="btn btn-outline-secondary" href="<?= $esc(base_url('admin/usuarios')) ?>">Limpar</a></div>
</form>
<p class="pm-muted small mb-2"><?= (int)$total ?> usuário(s)</p>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Usuário</th><th>Perfil</th><th>Status</th><th>Cadastro (UTC)</th><th>Ações</th></tr></thead><tbody>
<?php foreach($items as $u):?>
<tr><td><div class="d-flex align-items-center gap-3"><span class="pm-avatar"><i class="fa-solid fa-user"></i></span><div class="pm-title"><div class="fw-semibold"><?= $esc($u['name']) ?><?= $u['id']===$me?' (você)':'' ?></div><div class="small pm-muted"><?= $esc($u['email']) ?></div></div></div></td>
<td><span class="pm-pill pm-role-<?= $esc($u['role']) ?>"><?= $esc(Permissions::ROLES[$u['role']]) ?></span></td><td><span class="pm-pill <?= $u['active']?'pm-published':'pm-inactive' ?>"><?= $u['active']?'Ativo':'Inativo' ?></span></td><td class="text-nowrap"><?= $esc(date('d/m/Y',strtotime($u['created_at']))) ?></td>
<td><a class="btn btn-sm btn-outline-info" href="<?= $esc(base_url($u['id']===$me?'admin/perfil':'admin/usuario?id='.$u['id'])) ?>" title="Editar <?= $esc($u['name']) ?>"><i class="fa-solid fa-pen"></i><span class="visually-hidden">Editar</span></a></td></tr>
<?php endforeach;?>
<?php if(!$items):?><tr><td colspan="5" class="text-center py-5 pm-muted">Nenhum usuário encontrado.</td></tr><?php endif;?>
</tbody></table></div>
<?php if($pages>1):?><nav class="pm-pagination d-flex gap-2 justify-content-end mt-4" aria-label="Paginação"><?php if($page>1):?><a href="<?= $esc($pageUrl($page-1)) ?>">Anterior</a><?php endif;?><span>Página <?= $page ?> de <?= $pages ?></span><?php if($page<$pages):?><a href="<?= $esc($pageUrl($page+1)) ?>">Próxima</a><?php endif;?></nav><?php endif;?>
</section>
<section class="pm-card"><h2 class="h5 mb-3">Níveis de acesso</h2><div class="table-responsive"><table class="table"><thead><tr><th>Permissão</th><th>Superadministrador</th><th>Administrador</th><th>Editor</th></tr></thead><tbody>
<?php foreach([
['Consultar artigos e projetos','Sim','Sim','Sim'],
['Criar e editar rascunhos','Sim','Sim','Sim'],
['Editar conteúdo publicado','Sim','Sim','Não'],
['Publicar, destacar e despublicar','Sim','Sim','Não'],
['Excluir conteúdo','Sim','Sim','Não'],
['Gerenciar categorias','Sim','Sim','Não'],
['Consultar e enviar mídias','Sim','Sim','Sim'],
['Editar e remover mídias','Sim','Sim','Não'],
['Configurações gerais do site','Sim','Não','Não'],
['Consultar e gerenciar leads','Sim','Sim','Não'],
['Gerenciar propostas e PDFs','Sim','Sim','Não'],
['Excluir leads e histórico','Sim','Não','Não'],
['Cadastrar e gerenciar usuários','Sim','Não','Não'],
['Alterar o próprio perfil e senha','Sim','Sim','Sim']
] as $rule):?><tr><?php foreach($rule as $i=>$value):?><td class="<?= $i===0?'':($value==='Sim'?'text-info':'pm-muted') ?>"><?= $esc($value) ?></td><?php endforeach;?></tr><?php endforeach;?>
</tbody></table></div></section>
<?php $content=ob_get_clean();$title='Usuários';$active='users';require __DIR__.'/layout.php';?>
