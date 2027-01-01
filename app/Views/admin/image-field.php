<?php
use App\Core\ImageUpload;
use App\Models\Media;
$current=(string)($record['image']??'');
try {$valid=ImageUpload::validateUrl($current);}catch(\Throwable $e){$valid='';}
$selected=(int)($record['media_id']??0);
$library=(new Media())->options();
?>
<div class="col-12" data-media-picker>
<label for="media_id" class="form-label">Escolher da biblioteca</label>
<?php if($library):?>
<input id="library-search" type="search" class="form-control mb-2" placeholder="Pesquisar imagens da biblioteca" aria-label="Pesquisar imagens da biblioteca" data-media-search>
<select id="media_id" name="media_id" class="form-select" data-media-select><option value="">Manter imagem atual / não selecionar</option><?php foreach($library as $media):?><option value="<?= (int)$media['id'] ?>" data-preview="<?= $esc(ImageUpload::url($media['path'])) ?>" <?= $selected===(int)$media['id']?'selected':'' ?>><?= $esc($media['title'].($media['source']==='external'?' · URL externa':' · Local')) ?></option><?php endforeach;?></select>
<div class="mt-2"><img class="pm-preview" data-media-preview alt="Imagem selecionada" hidden></div>
<?php else:?><p class="form-text">A biblioteca ainda está vazia. Envie uma imagem abaixo.</p><?php endif;?>
<a class="pm-link small d-inline-block mt-2" href="<?= $esc(base_url('admin/midias')) ?>" target="_blank" rel="noopener">Abrir biblioteca de mídia <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i></a>
</div>
<div class="col-12">
<label for="image_upload" class="form-label">Enviar nova imagem</label>
<?php if($valid!==''):?><div class="mb-3"><img class="pm-preview" src="<?= $esc(ImageUpload::url($valid)) ?>" alt="Imagem atual"><div class="form-check mt-2"><input type="checkbox" class="form-check-input" id="remove_image" name="remove_image" value="1"><label class="form-check-label small" for="remove_image">Remover imagem atual</label></div></div><?php endif;?>
<input id="image_upload" type="file" name="image_upload" accept="image/jpeg,image/png,image/webp" class="form-control">
<div class="form-text">JPG, PNG ou WebP, até 3 MB. A imagem será adicionada à biblioteca ao salvar o conteúdo.</div>
</div>
<div class="col-12"><label for="image_url" class="form-label">Ou informe uma URL de imagem (opcional)</label><input id="image_url" type="url" name="image_url" maxlength="2048" class="form-control" placeholder="https://..."><div class="form-text">Prioridade: novo arquivo, URL, seleção da biblioteca. Para remover a capa, marque a opção de remoção sem escolher outra imagem.</div></div>
