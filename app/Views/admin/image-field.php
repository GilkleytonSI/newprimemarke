<?php
use App\Core\ImageUpload;
$current=(string)($record['image']??'');
try {$valid=ImageUpload::validateUrl($current);}catch(\Throwable $e){$valid='';}
?>
<div class="col-12">
<label for="image_upload" class="form-label">Imagem de capa</label>
<?php if($valid!==''):?><div class="mb-3"><img class="pm-preview" src="<?= $esc(ImageUpload::url($valid)) ?>" alt="Imagem atual"><div class="form-check mt-2"><input type="checkbox" class="form-check-input" id="remove_image" name="remove_image" value="1"><label class="form-check-label small" for="remove_image">Remover imagem atual</label></div></div><?php endif;?>
<input id="image_upload" type="file" name="image_upload" accept="image/jpeg,image/png,image/webp" class="form-control">
<div class="form-text">JPG, PNG ou WebP, até 3 MB. O envio substitui a capa anterior.</div>
</div>
<div class="col-12"><label for="image_url" class="form-label">Ou informe uma URL de imagem (opcional)</label><input id="image_url" type="url" name="image_url" maxlength="2048" class="form-control" placeholder="https://..."><div class="form-text">Se enviar um arquivo, ele terá prioridade sobre a URL. Para remover a capa existente, marque “Remover imagem atual”.</div></div>
