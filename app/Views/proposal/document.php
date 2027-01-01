<?php
// Shared commercial document; no internal notes or administrative actions.
$client=$proposal['snapshot']['client'];$issuer=$proposal['snapshot']['issuer'];
?>
<div class="pm-proposal-parties">
 <section><h2>Emitente</h2><strong><?= $esc($issuer['name']) ?></strong><?php foreach([$issuer['email'],$issuer['phone'],$issuer['site']] as $v)if($v!==''):?><div><?= $esc($v) ?></div><?php endif;?></section>
 <section><h2>Cliente</h2><strong><?= $esc($client['name']) ?></strong><?php foreach([$client['company'],$client['email'],$client['phone']] as $v)if($v!==''):?><div><?= $esc($v) ?></div><?php endif;?></section>
 <section><h2>Validade</h2><strong><?= $esc(\App\Models\Lead::date($proposal['valid_until'])) ?></strong><div>Emissão: <?= $esc(\App\Models\Lead::dateTime($proposal['sent_at']??$proposal['created_at'])) ?></div></section>
</div>
<h2 class="pm-proposal-section-title">Serviços e investimento</h2>
<div class="pm-proposal-document-items">
<?php foreach($proposal['items'] as $item):?><article class="pm-proposal-document-item"><div><strong><?= $esc($item['title']) ?></strong><?php if($item['description']!==''):?><p><?= $esc($item['description']) ?></p><?php endif;?></div><div><?= (int)$item['quantity'] ?> × <?= $esc(\App\Models\Proposal::money((int)$item['unit_cents'])) ?></div><strong><?= $esc(\App\Models\Proposal::money((int)$item['total_cents'])) ?></strong></article><?php endforeach;?>
</div>
<div class="pm-proposal-document-totals"><div><span>Subtotal</span><strong><?= $esc(\App\Models\Proposal::money((int)$proposal['subtotal_cents'])) ?></strong></div><div><span>Desconto<?= $proposal['discount_type']==='percent'?' ('.$esc(\App\Models\Proposal::decimal((int)$proposal['discount_value'])).'%)':'' ?></span><strong><?= $esc(\App\Models\Proposal::money((int)$proposal['discount_cents'])) ?></strong></div><div class="pm-proposal-total"><span>Total</span><strong><?= $esc(\App\Models\Proposal::money((int)$proposal['total_cents'])) ?></strong></div></div>
<section class="pm-proposal-terms"><h2>Condições de pagamento</h2><p><?= $esc($proposal['payment_terms']) ?></p></section>
<?php if($proposal['delivery']!==''):?><section class="pm-proposal-terms"><h2>Prazo de entrega</h2><p><?= $esc($proposal['delivery']) ?></p></section><?php endif;?>
<?php if($proposal['terms']!==''):?><section class="pm-proposal-terms"><h2>Condições e observações</h2><p><?= $esc($proposal['terms']) ?></p></section><?php endif;?>
<?php if($proposal['responded_at']!==null):?><section class="pm-proposal-response"><h2>Resposta registrada</h2><strong><?= $esc(\App\Models\Proposal::STATUSES[$proposal['status']]) ?> por <?= $esc($proposal['response_name']) ?></strong><p><?= $esc(\App\Models\Lead::dateTime($proposal['responded_at'])) ?></p><?php if($proposal['response_note']!==''):?><p><?= $esc($proposal['response_note']) ?></p><?php endif;?></section><?php endif;?>
