<?php
use App\Core\{Csrf,ImageUpload};
use App\Models\SiteSettings;
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$title='Configurações do site';$active='settings';
$tabIcons=['marca'=>'fa-palette','contato'=>'fa-address-card','redes'=>'fa-share-nodes','textos'=>'fa-file-lines','seo'=>'fa-magnifying-glass'];
ob_start();
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4"><div><h1 class="pm-heading mb-2">Configurações do site</h1><p class="pm-muted mb-0">Gerencie a apresentação, os canais de atendimento e a presença do site nos buscadores.</p></div><a href="<?= $esc(base_url()) ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary">Ver site <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i></a></div>
<nav aria-label="Seções de configuração" class="pm-settings-tabs mb-4"><?php foreach(SiteSettings::TABS as $key=>$label):?><a class="btn <?= $key===$tab?'btn-primary':'btn-outline-secondary' ?>" href="<?= $esc(base_url('admin/configuracoes?tab='.$key)) ?>" <?= $key===$tab?'aria-current="page"':'' ?>><i class="fa-solid <?= $tabIcons[$key] ?> me-1"></i><?= $esc($label) ?></a><?php endforeach;?></nav>
<?php if(!empty($flash)):?><div class="alert alert-<?= $flash['type']==='danger'?'danger':'success' ?>" role="status"><?= $esc($flash['message']) ?></div><?php endif;?>
<?php if($error!==''):?><div class="alert alert-danger" role="alert"><?= $esc($error) ?></div><?php endif;?>
<form action="<?= $esc(base_url('admin/configuracoes/salvar')) ?>" method="post" enctype="multipart/form-data">
<input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>"><input type="hidden" name="tab" value="<?= $esc($tab) ?>">
<?php foreach(SiteSettings::definitions()[$tab] as $section=>$fields):?>
<section class="pm-card mb-3"><h2 class="h5 mb-3"><?= $esc($section) ?></h2><div class="row g-3">
<?php foreach($fields as $key=>[$label,$type,$max,$default,$required,$hint]):$value=$values[$key]??'';?>
<?php if($type==='image'):?>
<div class="col-12"><div class="pm-settings-image" data-media-picker>
<div class="pm-settings-image-preview">
<?php if($value!==''):?><img src="<?= $esc(ImageUpload::url($value)) ?>" alt="<?= $esc($label) ?>" class="pm-settings-current-image" data-settings-current><?php else:?><span class="pm-muted small" data-settings-current><i class="fa-regular fa-image fa-2x d-block mb-2"></i>Sem imagem personalizada</span><?php endif;?>
<img class="pm-settings-current-image" data-media-preview alt="Imagem selecionada" hidden>
</div>
<div class="min-w-0">
<label class="form-label" for="<?= $esc($key) ?>_media"><?= $esc($label) ?></label>
<select id="<?= $esc($key) ?>_media" name="<?= $esc($key) ?>_media" class="form-select mb-2" data-media-select><option value="">Manter imagem atual</option><?php foreach($library as $m):?><option value="<?= (int)$m['id'] ?>" data-preview="<?= $esc(ImageUpload::url($m['path'])) ?>"><?= $esc($m['title']) ?></option><?php endforeach;?></select>
<label class="form-label small pm-muted" for="<?= $esc($key) ?>_upload">Ou envie uma imagem</label><input id="<?= $esc($key) ?>_upload" name="<?= $esc($key) ?>_upload" type="file" accept="image/png,image/jpeg,image/webp" class="form-control mb-2" data-settings-file>
<label class="form-label small pm-muted" for="<?= $esc($key) ?>_url">Ou informe uma URL externa</label><input id="<?= $esc($key) ?>_url" name="<?= $esc($key) ?>_url" type="url" maxlength="2048" class="form-control mb-2" placeholder="https://...">
<?php if($value!==''):?><div class="form-check"><input id="<?= $esc($key) ?>_remove" name="<?= $esc($key) ?>_remove" type="checkbox" value="1" class="form-check-input"><label for="<?= $esc($key) ?>_remove" class="form-check-label">Remover imagem atual</label></div><?php endif;?>
<div class="form-text"><?= $esc($hint) ?> JPG, PNG ou WebP, até 3 MB. O envio tem prioridade sobre URL e seleção.</div>
</div></div></div>
<?php elseif($type==='checkbox'):?>
<div class="col-12"><div class="form-check form-switch"><input id="<?= $esc($key) ?>" name="<?= $esc($key) ?>" type="checkbox" value="1" class="form-check-input" <?= $value==='1'?'checked':'' ?>><label for="<?= $esc($key) ?>" class="form-check-label"><?= $esc($label) ?></label></div><div class="form-text"><?= $esc($hint) ?></div></div>
<?php else:?>
<div class="<?= $type==='textarea'?'col-12':'col-md-6' ?>"><label class="form-label" for="<?= $esc($key) ?>"><?= $esc($label) ?><?= $required?' *':'' ?></label>
<?php if($type==='textarea'):?><textarea id="<?= $esc($key) ?>" name="<?= $esc($key) ?>" maxlength="<?= $max ?>" rows="<?= in_array($key,['hero_phrases_pt','hero_phrases_en','about_features'],true)?4:3 ?>" class="form-control" <?= $required?'required':'' ?>><?= $esc($value) ?></textarea>
<?php else:?><input id="<?= $esc($key) ?>" name="<?= $esc($key) ?>" type="<?= in_array($type,['url','site_url'],true)?'url':(in_array($type,['tel','whatsapp'],true)?'tel':$type) ?>" maxlength="<?= $max ?>" class="form-control" value="<?= $esc($value) ?>" <?= $required?'required':'' ?>>
<?php endif;?>
<?php if($hint!==''):?><div class="form-text"><?= $esc($hint) ?></div><?php endif;?></div>
<?php endif;?>
<?php endforeach;?>
</div></section>
<?php endforeach;?>
<?php if($tab==='seo'):?><section class="pm-card mb-3"><h2 class="h5 mb-3">Prévia do resultado de busca (Home)</h2><div class="pm-seo-preview"><div class="small"><?= $esc($values['site_url']?:'Endereço público ainda não configurado') ?></div><div class="pm-seo-title"><?= $esc($values['seo_home_title']?:$values['brand_name']) ?></div><p class="mb-0"><?= $esc($values['seo_home_description']) ?></p></div><div class="form-text mt-2">Prévia após o envio do formulário. Os buscadores podem exibir um título ou trecho diferente.</div></section><?php endif;?>
<div class="pm-settings-actions d-flex flex-wrap justify-content-end gap-2"><a class="btn btn-outline-secondary" href="<?= $esc(base_url('admin/configuracoes?tab='.$tab)) ?>">Cancelar alterações</a><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Salvar configurações</button></div>
</form>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
