<?php
// Included for each existing version, after admin-only file information.
$share=$portalShares[(int)$v['id']]??null;
$latest=!empty($versions)&&(int)$versions[0]['id']===(int)$v['id'];
$mode=null;if($latest&&$portalSettings['visible']&&(!$share||!$share['visible'])){
 if($editable&&$d['status']==='review'&&(!$share||$share['status']==='review'))$mode='review';
 elseif($d['status']==='approved'&&$project['status']!=='cancelled'&&(!$share||$share['status']!=='changes'))$mode='final';
}
?>
<div class="pm-portal-share w-100">
<?php if($share):?><div class="small"><span class="pm-pill pm-crm-<?= $share['visible']?'active':'inactive' ?>"><?= $share['visible']?'Portal · '.($share['status']==='review'?'Em revisão pelo cliente':\App\Models\PortalProject::STATES[$share['status']]):'Portal · acesso revogado' ?></span></div>
<?php if($share['decision_at']):?><div class="small pm-crm-text mt-2"><strong><?= $esc(\App\Models\PortalProject::STATES[$share['status']]) ?></strong> · <?= $esc($share['decision_name'].' · '.\App\Models\Lead::dateTime($share['decision_at'])) ?><?php if($share['decision_note']!==''):?><div><?= $esc($share['decision_note']) ?></div><?php endif;?></div><?php endif;?>
<?php else:?><div class="small pm-muted">Arquivo privado — não compartilhado.</div><?php endif;?>
<?php if($mode||($share&&$share['visible'])):?>
<details class="mt-2"><summary class="pm-link small"><?= $mode?($mode==='review'?'Solicitar revisão do cliente':'Disponibilizar arquivo final'):'Revogar acesso a esta versão' ?></summary>
<form method="post" action="<?= $esc(base_url('admin/portal/entrega')) ?>" class="pm-work-edit"><input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>"><input type="hidden" name="project_id" value="<?= $pid ?>"><input type="hidden" name="revision" value="<?= $rev ?>"><input type="hidden" name="version_id" value="<?= (int)$v['id'] ?>"><input type="hidden" name="mode" value="<?= $mode?:'revoke' ?>">
<?php if($mode):?><label class="form-label w-100">Mensagem para o cliente<textarea class="form-control" name="public_note" maxlength="2000" rows="2"></textarea></label><?php endif;?>
<label class="small d-flex gap-2 align-items-start mb-2"><input class="form-check-input" type="checkbox" name="confirm" value="1" required> <?= $mode?'Confirmo que o cliente poderá baixar este arquivo.':'Confirmo a retirada do acesso no portal.' ?></label><button class="btn btn-outline-<?= $mode?'info':'danger' ?> btn-sm"><?= $mode?'Liberar versão':'Revogar acesso' ?></button></form></details><?php endif;?></div>
