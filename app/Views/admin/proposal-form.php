<?php
use App\Core\Csrf;
use App\Models\{Proposal,Lead,SiteSettings};
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$id=$proposal?(int)$proposal['id']:0;$stage=$proposal?$proposal['effective']:'draft';$editable=$stage==='draft';
$title=$id?'Proposta '.Proposal::ref($id):'Nova proposta';$active='proposals';$csrf=Csrf::token();
$services=array_values(array_unique(array_filter(array_map(static fn($i)=>SiteSettings::get('service_'.$i.'_title'),range(1,6)))));
$renderItem=static function($i,array $item)use($esc){?>
<div class="pm-proposal-item" data-proposal-item>
 <div class="pm-lead-heading mb-2"><strong data-item-number>Item <?= $i+1 ?></strong><button type="button" class="btn btn-outline-danger btn-sm" data-remove-item aria-label="Remover item <?= $i+1 ?>"><i class="fa-solid fa-trash"></i> Remover</button></div>
 <div class="pm-proposal-item-grid">
  <label class="form-label pm-proposal-full">Serviço / item *<input class="form-control" required maxlength="120" name="items[<?= $i ?>][title]" data-item-field="title" list="proposal-services" value="<?= $esc($item['title']??'') ?>"></label>
  <label class="form-label pm-proposal-full">Descrição<textarea name="items[<?= $i ?>][description]" maxlength="600" rows="2" class="form-control" data-item-field="description"><?= $esc($item['description']??'') ?></textarea></label>
  <label class="form-label">Quantidade *<input class="form-control" name="items[<?= $i ?>][quantity]" type="number" min="1" max="1000" required data-item-field="quantity" value="<?= $esc($item['quantity']??'1') ?>"></label>
  <label class="form-label">Valor unitário (R$) *<input class="form-control" inputmode="decimal" maxlength="15" required name="items[<?= $i ?>][unit]" data-item-field="unit" value="<?= $esc($item['unit']??'0,00') ?>"></label>
  <div class="pm-proposal-item-total"><span class="small pm-muted">Total do item</span><strong data-item-total>R$ 0,00</strong></div>
 </div>
</div>
<?php };
ob_start();
?>
<div class="pm-lead-heading mb-4"><div><a class="pm-link small" href="<?= $esc(base_url('admin/propostas')) ?>">Voltar às propostas</a><h1 class="pm-heading mt-2 mb-2"><?= $id?$esc(Proposal::ref($id)):'Nova proposta comercial' ?></h1><div class="d-flex flex-wrap gap-2 align-items-center"><span class="pm-pill pm-proposal-<?= $esc($stage) ?>"><?= $esc(Proposal::STATUSES[$stage]) ?></span><a class="pm-link small" href="<?= $esc(base_url('admin/lead?id='.(int)$lead['id'])) ?>"><?= $esc(Lead::reference((int)$lead['id']).' · '.$lead['name']) ?></a></div></div><div class="pm-proposal-actions"><?php if($id):?><a class="btn btn-outline-secondary" href="<?= $esc(base_url('admin/proposta/pdf?id='.$id)) ?>"><i class="fa-solid fa-file-pdf me-1"></i> Baixar PDF</a><a class="btn btn-outline-secondary" href="<?= $esc(base_url('admin/proposta?lead_id='.(int)$lead['id'])) ?>">Nova proposta</a><?php endif;?></div></div>
<?php if($flash):?><div class="alert alert-success" role="status"><?= $esc($flash['message']) ?></div><?php endif;?>
<?php if($error!==''):?><div class="alert alert-danger" role="alert"><?= $esc($error) ?></div><?php endif;?>
<?php if($shareUrl!==''):?><section class="pm-card pm-proposal-share mb-4"><h2 class="h5">Link privado do cliente</h2><p class="small pm-muted">Copie e envie por seu canal de atendimento. Por segurança, ele aparece apenas após gerar ou renovar. Não compartilhe publicamente.</p><div class="pm-proposal-actions"><input class="form-control" id="proposal-share-url" readonly data-share-url value="<?= $esc($configuredUrl?:$shareUrl) ?>" data-relative-url="<?= $esc($shareUrl) ?>"><button type="button" class="btn btn-primary" data-copy-proposal>Copiar link</button><a class="btn btn-outline-secondary" target="_blank" rel="noopener noreferrer" href="<?= $esc($shareUrl) ?>">Testar link local</a></div><div class="small mt-2" role="status" data-copy-status></div><p class="form-text mb-0">Se estiver no localhost, o link só funcionará fora da sua máquina após publicar o site e configurar a URL pública.</p></section><?php endif;?>
<?php if($id&&$stage==='accepted'&&\App\Core\AdminAuth::can('contracts.manage')):$linkedContract=\App\Models\Contract::forProposal($id);$linkedClient=\App\Models\Client::forLead((int)$lead['id']);?>
<section class="pm-card mb-3"><div class="pm-lead-heading"><div><h2 class="h5 mb-1">Contrato e cliente</h2><p class="small pm-muted mb-0">Proposta aceita. Preserve o histórico comercial ao gerar a minuta.</p></div><div class="pm-proposal-actions"><?php if($linkedClient):?><a class="btn btn-outline-secondary" href="<?= $esc(base_url('admin/cliente?id='.$linkedClient['id'])) ?>">Ver cliente</a><?php else:?><a class="btn btn-outline-info" href="<?= $esc(base_url('admin/cliente?lead_id='.$lead['id'])) ?>">Converter em cliente</a><?php endif;?><?php if($linkedContract):?><a class="btn btn-outline-info" href="<?= $esc(base_url('admin/contrato?id='.$linkedContract['id'])) ?>">Ver contrato</a><?php elseif($linkedClient&&$linkedClient['status']==='active'):?><a class="btn btn-primary" href="<?= $esc(base_url('admin/contrato?proposal_id='.$id)) ?>">Gerar contrato</a><?php endif;?></div></div></section>
<?php endif;?>
<?php if($editable):?>
<form data-proposal-form action="<?= $esc(base_url('admin/proposta/salvar')) ?>" method="post">
<input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>"><input type="hidden" name="id" value="<?= $id?:'' ?>"><input type="hidden" name="revision" value="<?= $proposal?(int)$proposal['revision']:'' ?>"><input type="hidden" name="lead_id" value="<?= (int)$lead['id'] ?>">
<div class="pm-proposal-editor">
<div class="min-w-0">
<section class="pm-card mb-3"><h2 class="h5 mb-3">Informações da proposta</h2><div class="pm-lead-form-grid">
<label class="form-label pm-lead-wide">Título *<input class="form-control" name="title" maxlength="160" required value="<?= $esc($values['title']) ?>"></label>
<label class="form-label">Validade da proposta *<input class="form-control" type="date" name="valid_until" required min="<?= $esc(Lead::today()) ?>" value="<?= $esc($values['valid_until']) ?>"></label>
<label class="form-label">Prazo de entrega<input class="form-control" name="delivery" maxlength="240" value="<?= $esc($values['delivery']) ?>" placeholder="Ex.: 15 dias úteis após aprovação"></label>
<label class="form-label pm-lead-wide">Condições de pagamento *<textarea class="form-control" name="payment_terms" required maxlength="1800" rows="3" placeholder="Ex.: 50% na aprovação e 50% na entrega"><?= $esc($values['payment_terms']) ?></textarea></label>
<label class="form-label pm-lead-wide">Condições e observações<textarea class="form-control" name="terms" maxlength="4000" rows="4"><?= $esc($values['terms']) ?></textarea></label>
</div></section>
<section class="pm-card mb-3"><div class="pm-lead-heading mb-3"><h2 class="h5 mb-0">Itens da proposta</h2><button type="button" class="btn btn-outline-secondary btn-sm" data-add-item><i class="fa-solid fa-plus"></i> Adicionar item</button></div><datalist id="proposal-services"><?php foreach($services as $v):?><option value="<?= $esc($v) ?>"><?php endforeach;?></datalist>
<div data-proposal-items><?php foreach(array_values($values['items']) as $i=>$item)$renderItem($i,$item);?></div><template data-proposal-template><?php $renderItem(0,['title'=>'','description'=>'','quantity'=>'1','unit'=>'0,00']);?></template><p class="small pm-muted mb-0 mt-2">Até 20 itens. Use valores sem separador de milhar: 1250,00.</p></section>
</div><div class="min-w-0">
<section class="pm-card mb-3 pm-proposal-summary"><h2 class="h5 mb-3">Investimento</h2><label class="form-label" for="discount-type">Desconto</label><select class="form-select mb-3" id="discount-type" name="discount_type"><?php foreach(Proposal::DISCOUNTS as $key=>$label):?><option value="<?= $esc($key) ?>" <?= $values['discount_type']===$key?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach;?></select><label class="form-label" for="discount-value">Valor ou percentual</label><input class="form-control mb-3" id="discount-value" name="discount_value" maxlength="15" inputmode="decimal" value="<?= $esc($values['discount_value']) ?>">
<div class="pm-proposal-total-line"><span>Subtotal</span><strong data-proposal-subtotal><?= $proposal?Proposal::money((int)$proposal['subtotal_cents']):'R$ 0,00' ?></strong></div><div class="pm-proposal-total-line"><span>Desconto</span><strong data-proposal-discount><?= $proposal?Proposal::money((int)$proposal['discount_cents']):'R$ 0,00' ?></strong></div><div class="pm-proposal-total"><span>Total</span><strong data-proposal-total><?= $proposal?Proposal::money((int)$proposal['total_cents']):'R$ 0,00' ?></strong></div><p class="small pm-muted mt-2 mb-0" data-proposal-error role="status"></p><button class="btn btn-primary w-100 mt-3" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i> Salvar rascunho</button>
</section>
<section class="pm-card mb-3"><h2 class="h5">Cliente vinculado</h2><strong><?= $esc($lead['name']) ?></strong><div class="small pm-muted"><?= $esc($lead['company']) ?></div><div class="small pm-muted"><?= $esc($lead['email']) ?></div><div class="small pm-muted"><?= $esc($lead['phone']) ?></div><p class="small pm-muted mt-2 mb-0">Os dados comerciais do cliente e da marca são gravados no rascunho ao salvar.</p></section>
</div>
</div>
</form>
<?php else:?>
<section class="pm-card mb-3"><h2 class="h4"><?= $esc($proposal['title']) ?></h2><?php require dirname(__DIR__).'/proposal/document.php';?></section>
<?php endif;?>
<?php if($id):?>
<div class="pm-proposal-editor">
 <div class="min-w-0">
 <?php if($editable):?><section class="pm-card mb-3"><h2 class="h5">Disponibilizar para o cliente</h2><p class="pm-muted small">Confira os dados salvos e baixe o PDF antes de liberar. Depois, os itens e condições não poderão ser editados.</p><form method="post" action="<?= $esc(base_url('admin/proposta/disponibilizar')) ?>"><input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="revision" value="<?= (int)$proposal['revision'] ?>"><div class="form-check mb-3"><input class="form-check-input" id="release-confirm" type="checkbox" name="confirm" value="1" required><label class="form-check-label" for="release-confirm">Confirmo a versão salva e desejo gerar o link privado.</label></div><button class="btn btn-success">Disponibilizar e gerar link</button></form></section><?php endif;?>
 <?php if($stage==='sent'):?><section class="pm-card mb-3"><h2 class="h5">Renovar link privado</h2><p class="small pm-muted">Gera um novo endereço e invalida o anterior. Não altera o orçamento.</p><form method="post" action="<?= $esc(base_url('admin/proposta/renovar')) ?>"><input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="revision" value="<?= (int)$proposal['revision'] ?>"><div class="form-check mb-3"><input class="form-check-input" id="rotate-confirm" type="checkbox" name="confirm" value="1" required><label class="form-check-label" for="rotate-confirm">Confirmo a invalidação do link anterior.</label></div><button class="btn btn-outline-secondary">Renovar link</button></form></section><?php endif;?>
 <?php if(in_array($proposal['status'],['draft','sent'],true)):?><section class="pm-card pm-lead-danger mb-3"><h2 class="h5">Cancelar proposta</h2><p class="small pm-muted">Preserva os valores e o histórico, mas impede novas respostas.</p><form action="<?= $esc(base_url('admin/proposta/cancelar')) ?>" method="post"><input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="revision" value="<?= (int)$proposal['revision'] ?>"><div class="form-check mb-3"><input class="form-check-input" id="cancel-confirm" type="checkbox" name="confirm" value="1" required><label class="form-check-label" for="cancel-confirm">Confirmo o cancelamento.</label></div><button class="btn btn-outline-danger">Cancelar proposta</button></form></section><?php endif;?>
 </div>
 <section class="pm-card min-w-0 mb-3"><h2 class="h5 mb-3">Histórico da proposta</h2><ol class="pm-timeline"><?php foreach($history as $event):?><li><span class="pm-timeline-dot"><i class="fa-solid fa-clock-rotate-left"></i></span><div><strong><?= $esc(Proposal::EVENTS[$event['event_type']]) ?></strong><div class="small pm-muted"><?= $esc($event['actor_name']) ?> · <?= $esc(Lead::dateTime($event['created_at'])) ?></div><p class="pm-timeline-text mt-2 mb-0"><?= $esc($event['description']) ?></p></div></li><?php endforeach;?></ol></section>
</div>
<?php endif;?>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
