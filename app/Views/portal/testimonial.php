<?php
use App\Core\Csrf;
use App\Models\Testimonial;
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$title='Minha avaliação';$status=$review['status']??null;$hasReview=$review&&$status!=='withdrawn';$values=$draft??($hasReview?$review:['public_name'=>$account['name'],'public_company'=>'','testimonial'=>'','rating'=>'']);
ob_start();?>
<div class="portal-heading"><div><p class="portal-accent">Sua experiência</p><h1>Minha avaliação</h1><p class="portal-muted">Compartilhe sua experiência com a PrimeMarke. Você decide quais informações podem aparecer no site.</p></div><a class="portal-link" href="<?= $esc(base_url()) ?>#depoimentos">Ver depoimentos no site ↗</a></div>
<?php if($flash):?><div class="portal-notice portal-success" role="status"><?= $esc($flash['message']) ?></div><?php endif;?>
<?php if($error!==''):?><div class="portal-notice portal-error" role="alert"><?= $esc($error) ?></div><?php endif;?>
<section class="portal-card portal-section review-form-card">
 <div class="portal-card-top"><h2><?= $hasReview?'Sua avaliação':'Avalie seu atendimento' ?></h2><?php if($status):?><span class="review-state review-state-<?= $esc($status) ?>"><?= $esc(Testimonial::STATUSES[$status]) ?></span><?php endif;?></div>
 <?php if($status==='published'):?><p class="portal-notice portal-success">Sua avaliação está publicada. Se você editar e enviar novamente, ela ficará oculta até nova aprovação.</p>
 <?php elseif($status==='pending'):?><p class="portal-muted">Recebemos sua avaliação. A equipe decidirá se ela será exibida no site.</p>
 <?php elseif($status==='hidden'):?><p class="portal-muted">Sua avaliação não está visível no site. Você pode atualizá-la ou retirar a autorização.</p>
 <?php elseif($status==='withdrawn'):?><p class="portal-muted">Seu depoimento anterior foi retirado. Se desejar, envie uma nova avaliação.</p><?php endif;?>
 <form class="portal-form" method="post" action="<?= $esc(base_url('portal/avaliacao/salvar')) ?>">
  <input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>"><input type="hidden" name="revision" value="<?= (int)($review['revision']??0) ?>">
  <fieldset class="review-fieldset"><legend>Qual nota você dá à sua experiência?</legend>
   <div class="review-rating"><?php $selected=(int)($values['rating']??0);foreach([5=>'Excelente',4=>'Muito boa',3=>'Boa',2=>'Regular',1=>'Ruim'] as $n=>$word):?>
    <input type="radio" id="rating-<?= $n ?>" name="rating" value="<?= $n ?>" required <?= $selected===$n?'checked':'' ?>><label for="rating-<?= $n ?>"><span aria-hidden="true">★</span><span class="review-radio-label"><?= $n ?> – <?= $esc($word) ?></span></label>
   <?php endforeach;?></div><p class="portal-muted portal-small-text">Selecione de 1 a 5 estrelas.</p>
  </fieldset>
  <div class="review-input-grid"><label>Nome que aparecerá no site<input name="public_name" maxlength="120" minlength="2" value="<?= $esc($values['public_name']??'') ?>" required autocomplete="name"></label><label>Empresa (opcional)<input name="public_company" maxlength="160" value="<?= $esc($values['public_company']??'') ?>" autocomplete="organization"></label></div>
  <label>Seu depoimento<textarea name="testimonial" minlength="10" maxlength="800" rows="5" required placeholder="Conte como foi sua experiência..."><?= $esc($values['testimonial']??'') ?></textarea></label>
  <p class="portal-muted portal-small-text">De 10 a 800 caracteres. Não inclua telefone, CPF, documentos ou informações confidenciais.</p>
  <label class="review-consent"><input type="checkbox" name="consent" value="1" required> <span>Autorizo a publicação do nome, empresa (se informada), nota e depoimento enviados nesta avaliação no site da PrimeMarke, inclusive em outros idiomas. Posso retirar esta autorização pelo portal.</span></label>
  <button class="portal-button" type="submit"><?= $hasReview?'Enviar atualização para análise':'Enviar avaliação' ?></button>
 </form>
</section>
<?php if($hasReview):?>
<section class="portal-card portal-section review-form-card"><h2>Retirar minha avaliação</h2><p class="portal-muted">Ao retirar a autorização, o depoimento será removido do site e o conteúdo enviado será apagado do cadastro de avaliações. Você poderá enviar outro depoimento depois.</p><form method="post" class="portal-form" action="<?= $esc(base_url('portal/avaliacao/retirar')) ?>"><input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>"><input type="hidden" name="revision" value="<?= (int)$review['revision'] ?>"><label class="review-consent"><input type="checkbox" name="confirm" value="1" required> <span>Confirmo que desejo retirar minha avaliação.</span></label><button class="portal-button portal-secondary" type="submit">Retirar avaliação</button></form></section>
<?php endif;?>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
