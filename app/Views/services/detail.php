<?php
use App\Models\{RecurringService as Service,Finance,Expense,Lead,Contract,Client};
require __DIR__.'/helpers.php';
$id=(int)$service['id'];$title=$id?'Serviço '.Service::ref($id):'Novo serviço recorrente';$active='services';
$v=static fn($key,$fallback='')=>$e(array_key_exists($key,$input)?$input[$key]:($service[$key]??$fallback));
$raw=static fn($key,$fallback='')=>$input[$key]??$service[$key]??$fallback;
$hidden='<input type="hidden" name="_csrf" value="'.$token.'"><input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="revision" value="'.(int)$service['revision'].'">';
$nextPreview='';if($id){try{$nextPreview=Service::nextDate($service['next_due'],(int)$service['cycle_months'],(int)$service['anchor_day']);}catch(\InvalidArgumentException $ignored){}}
$canRenew=$id&&$service['status']==='active'&&$service['client_status']==='active'&&$service['start_date']<=Service::today();
ob_start();?>
<div class="sup pm-services">
 <header class="sup-head"><div><a href="<?= $url('servicos',['client_id'=>$client['id']]) ?>">← Serviços do cliente</a><h1><?= $id?$e($service['title']):'Novo serviço recorrente' ?></h1><p><?= $e($client['name']) ?> · <?= $id?$e(Service::ref($id)):'Cadastro' ?></p></div><?php if($id):?><?= $statePill($service) ?><?php endif;?></header><?php $notices();?>
 <?php if($id):?><div class="pm-srv-stats pm-srv-detail-stats"><div><small><?= $service['status']==='active'?'Próxima renovação':'Data de referência' ?></small><strong><?= $e(Lead::date($service['next_due'])) ?></strong></div><div><small>Valor cobrado por ciclo</small><strong><?= $e($money($service['charge_cents'])) ?></strong></div><div><small>Custo por ciclo</small><strong><?= $e($money($service['cost_cents'])) ?></strong></div><div><small>Margem prevista por ciclo</small><strong><?= $e($money((int)$service['charge_cents']-(int)$service['cost_cents'])) ?></strong></div></div>
 <div class="sup-actions pm-srv-quick"><a class="sup-btn secondary" href="<?= $e(base_url('admin/cliente?id='.$client['id'])) ?>">Ficha do cliente</a><?php if($service['contract_id']):?><a class="sup-btn secondary" href="<?= $e(base_url('admin/contrato?id='.$service['contract_id'])) ?>">Contrato</a><?php endif;?><a class="sup-btn secondary" href="<?= $e(base_url('admin/financeiro?client_id='.$client['id'])) ?>">Cobranças do cliente</a><a class="sup-btn secondary" href="<?= $e(base_url('admin/agenda?month='.substr($service['next_due'],0,7).'&source=service')) ?>">Agenda</a></div><?php endif;?>
 <?php if(!$id||$service['status']!=='cancelled'):?>
 <form class="sup-card sup-form" method="post" action="<?= $url('servico/salvar') ?>">
 <input type="hidden" name="_csrf" value="<?= $token ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="revision" value="<?= $v('revision') ?>"><input type="hidden" name="client_id" value="<?= (int)$client['id'] ?>"><input type="hidden" name="request_key" value="<?= $v('request_key') ?>">
 <h2>Dados do serviço</h2>
 <div class="pm-srv-form-grid">
 <label class="pm-srv-wide">Nome comercial (visível ao cliente se compartilhado ou faturado)<input name="title" maxlength="160" value="<?= $v('title') ?>" placeholder="Ex.: Licença mensal do sistema" required></label>
 <label>Tipo<select name="kind" required><?php $opt(Service::KINDS,$raw('kind'));?></select></label>
 <label>Identificador / domínio<input name="resource_label" maxlength="200" value="<?= $v('resource_label') ?>" placeholder="Ex.: exemplo.com.br"></label>
 <label>Fornecedor (interno)<input name="supplier" maxlength="160" value="<?= $v('supplier') ?>" placeholder="Ex.: provedor de hospedagem"></label>
 <label>Responsável<?php $owners=[''=>'Sem responsável'];foreach($staff as $u)if($u['active']||(int)$raw('owner_id')===(int)$u['id'])$owners[$u['id']]=$u['name'].(!$u['active']?' (inativo)':'');?><select name="owner_id"><?php $opt($owners,$raw('owner_id'));?></select></label>
 <label class="pm-srv-wide">Contrato vinculado (opcional para controle; necessário para emitir cobrança)<select name="contract_id"><option value="">Sem contrato</option><?php foreach($contracts as $c):?><option value="<?= (int)$c['id'] ?>" <?= (int)$raw('contract_id')===(int)$c['id']?'selected':'' ?>><?= $e(Contract::ref((int)$c['id']).' · '.$c['title'].' · '.Contract::STATUSES[$c['status']]) ?></option><?php endforeach;?></select></label>
 <label>Periodicidade<select name="cycle_months"><?php $opt(Service::CYCLES,$raw('cycle_months'));?></select></label>
 <label>Início<input type="date" name="start_date" min="2000-01-01" max="2100-12-31" value="<?= $v('start_date') ?>" required></label>
 <label>Próxima renovação<input type="date" name="next_due" min="2000-01-01" max="2100-12-31" value="<?= $v('next_due') ?>" required></label>
 <label>Valor cobrado por ciclo (R$)<input name="charge" inputmode="decimal" maxlength="18" value="<?= $v('charge',$decimal($service['charge_cents'])) ?>" required></label>
 <label>Custo por ciclo (R$)<input name="cost" inputmode="decimal" maxlength="18" value="<?= $v('cost',$decimal($service['cost_cents'])) ?>" required></label>
 <label class="pm-srv-wide">Anotações internas<textarea name="internal_notes" maxlength="5000" rows="3"><?= $v('internal_notes') ?></textarea></label>
 </div>
 <div class="pm-srv-share"><h3>Portal do Cliente</h3><label class="sup-check"><input type="checkbox" name="portal_visible" value="1" <?= (string)$raw('portal_visible')==='1'?'checked':'' ?>> Compartilhar nome, identificador, preço, periodicidade, situação e vencimento com este cliente.</label><label>Observação pública<textarea name="public_note" maxlength="3000" rows="3"><?= $v('public_note') ?></textarea></label><small>Não insira senhas, chaves de acesso ou informações privadas no nome, identificador ou observação pública.</small></div>
 <?php if($id):?><label>Motivo (obrigatório para modificar valores, datas ou periodicidade)<textarea name="reason" maxlength="500" rows="2"><?= $v('reason') ?></textarea></label><?php endif;?>
 <div><button class="sup-btn">Salvar serviço</button></div>
 </form>
 <?php else:?><section class="sup-card"><strong>Serviço cancelado</strong><p>O cadastro permanece para consulta e auditoria. Acesse os lançamentos existentes para tratá-los no financeiro.</p><p><?= $e(Service::KINDS[$service['kind']].' · '.Service::CYCLES[(int)$service['cycle_months']]) ?></p></section><?php endif;?>
 <?php if($canRenew):?>
 <form class="sup-card sup-form" method="post" action="<?= $url('servico/acao') ?>"><?= $hidden ?><input type="hidden" name="action" value="renew">
 <div><h2>Registrar renovação</h2><p>Competência <?= $e(Lead::date($service['next_due'])) ?>. Ao confirmar, será registrada uma competência e calculada a nova data pela periodicidade. Os valores informados passarão a ser os valores do próximo ciclo.<?= $nextPreview!==''?' Próxima data prevista: '.$e(Lead::date($nextPreview)).'.':'' ?> A renovação não confirma pagamentos.</p></div>
 <div class="pm-srv-form-grid"><label>Valor cobrado nesta renovação (R$)<input name="charge" inputmode="decimal" maxlength="18" value="<?= $e($decimal($service['charge_cents'])) ?>" required></label><label>Custo desta renovação (R$)<input name="cost" inputmode="decimal" maxlength="18" value="<?= $e($decimal($service['cost_cents'])) ?>" required></label></div>
 <div class="pm-srv-fin-grid">
 <fieldset><legend>Contas a receber</legend><label>Operação<select name="charge_mode"><option value="none">Somente renovar</option><option value="generate">Gerar uma nova cobrança</option><option value="link">Vincular cobrança existente</option></select></label>
 <label>Vencimento (se gerar)<input type="date" name="charge_due" value="<?= $e($service['next_due']) ?>"></label>
 <label>ID da cobrança (se vincular)<input name="receivable_id" maxlength="25" placeholder="Ex.: COB-00001"></label><small>Para gerar, contrato ativo e competência dentro da vigência. O valor da cobrança existente deve coincidir com o valor informado.</small></fieldset>
 <fieldset><legend>Contas a pagar</legend><label>Operação<select name="expense_mode"><option value="none">Somente renovar</option><option value="generate">Gerar uma nova despesa</option><option value="link">Vincular parcela existente</option></select></label>
 <label>Vencimento (se gerar)<input type="date" name="expense_due" value="<?= $e(max(Service::today(),$service['next_due'])) ?>"></label>
 <label>ID da parcela (se vincular)<input name="payable_id" maxlength="25" placeholder="Ex.: PAG-00001"></label><small>Para gerar, informe fornecedor no cadastro e custo positivo. Despesas existentes são vinculadas sem alterar seus valores; o fornecedor deve coincidir quando informado.</small></fieldset></div>
 <label>Observação interna da renovação<textarea name="note" maxlength="500" rows="2"></textarea></label>
 <label class="sup-check"><input type="checkbox" name="confirm" value="1" required> Confirmo a renovação, os valores acordados e que não estou duplicando cobranças ou despesas já lançadas.</label>
 <div><button class="sup-btn">Confirmar renovação</button></div>
 </form>
 <?php elseif($id&&$service['status']!=='cancelled'):?><p class="sup-notice">Renovação indisponível enquanto o serviço estiver suspenso, não iniciado ou o cliente estiver inativo.</p><?php endif;?>
 <?php if($id&&$service['status']!=='cancelled'):?>
 <form class="sup-card sup-form" method="post" action="<?= $url('servico/acao') ?>"><?= $hidden ?><input type="hidden" name="action" value="status"><h2>Situação do serviço</h2>
 <div class="pm-srv-form-grid"><label>Alterar situação<select name="status"><?php if($service['status']==='active'):?><option value="paused">Suspender</option><?php else:?><option value="active">Reativar</option><?php endif;?><option value="cancelled">Cancelar definitivamente</option></select></label><label>Motivo<input name="reason" required maxlength="500"></label></div><small>Não altera cobranças, despesas ou serviços em provedores externos.</small><div><button class="sup-btn secondary">Atualizar situação</button></div></form>
 <?php endif;?>
 <?php if($id):?>
 <section class="sup-card"><h2>Histórico de renovações</h2>
 <?php require __DIR__.'/renewals.php';?>
 </section>
 <section class="sup-card"><h2>Histórico de alterações</h2>
 <?php foreach($history['items'] as $h):?><article class="sup-message"><small><?= $e(Lead::dateTime($h['created_at']).' · '.$h['actor_name']) ?></small><div class="sup-body"><?= $e($h['description']) ?></div></article><?php endforeach;?>
 <?php if($history['pages']>1):?><nav class="sup-pagination"><?php if($history['page']>1):?><a href="<?= $url('servico',['id'=>$id,'history_page'=>$history['page']-1]) ?>">Anterior</a><?php endif;?><span><?= $history['page'] ?> / <?= $history['pages'] ?></span><?php if($history['page']<$history['pages']):?><a href="<?= $url('servico',['id'=>$id,'history_page'=>$history['page']+1]) ?>">Próxima</a><?php endif;?></nav><?php endif;?>
 </section><?php endif;?>
</div><?php $content=ob_get_clean();require $layout;?>
