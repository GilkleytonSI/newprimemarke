<?php
use App\Core\{AdminAuth,Csrf};
use App\Models\{Lead,SiteSettings};
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$title=$lead?'Atendimento '.Lead::reference((int)$lead['id']):'Nova solicitação';$active='leads';
$token=Csrf::token();
$id=$lead?(int)$lead['id']:0;
$detail=base_url('admin/lead?id='.$id);
$serviceChoices=array_values(array_unique(array_filter(array_map(static fn($i)=>SiteSettings::get('service_'.$i.'_title'),range(1,6)))));
ob_start();
?>
<div class="pm-lead-heading mb-4">
 <div><a class="pm-link small" href="<?= $esc(base_url('admin/leads')) ?>"><i class="fa-solid fa-arrow-left me-1"></i> Central de Leads</a><h1 class="pm-heading mt-2 mb-2"><?= $lead?$esc($lead['name']):'Nova solicitação' ?></h1>
 <?php if($lead):?><div class="d-flex flex-wrap gap-2 align-items-center"><span class="pm-pill pm-lead-status-<?= $esc($lead['status']) ?>"><?= $esc(Lead::STATUSES[$lead['status']]) ?></span><span class="small pm-muted"><?= $esc(Lead::reference($id)) ?> · <?= $esc(Lead::SOURCES[$lead['source']]) ?> · <?= $esc(Lead::dateTime($lead['created_at'])) ?></span></div><?php else:?><p class="pm-muted mb-0">Registre uma oportunidade recebida por outro canal.</p><?php endif;?></div>
 <?php if($lead):?><div class="pm-lead-actions">
 <?php if($lead['email']!==''):?><a class="btn btn-outline-secondary" href="<?= $esc('mailto:'.str_replace('%40','@',rawurlencode($lead['email']))) ?>"><i class="fa-solid fa-envelope me-1"></i> E-mail</a><?php endif;?>
 <?php if(Lead::phoneUrl($lead['phone'])!==''):?><a class="btn btn-outline-secondary" href="<?= $esc(Lead::phoneUrl($lead['phone'])) ?>"><i class="fa-solid fa-phone me-1"></i> Ligar</a><?php endif;?>
 <?php if(Lead::whatsappUrl($lead['phone'])!==''):?><a class="btn btn-success" href="<?= $esc(Lead::whatsappUrl($lead['phone'])) ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-whatsapp me-1"></i> WhatsApp</a><?php endif;?></div><?php endif;?>
</div>
<?php if($id&&\App\Core\AdminAuth::can('agenda.manage')):?><div class="d-flex flex-wrap gap-2 mb-3"><a class="btn btn-outline-info btn-sm" href="<?= $esc(base_url('admin/agenda/evento?relation=lead:'.$id)) ?>"><i class="fa-solid fa-calendar-plus me-1"></i>Agendar compromisso</a></div><?php endif;?>
<?php if($flash):?><div class="alert alert-<?= $flash['type']==='danger'?'danger':'success' ?>" role="status"><?= $esc($flash['message']) ?></div><?php endif;?>
<?php if($error!==''):?><div class="alert alert-danger" role="alert"><?= $esc($error) ?></div><?php endif;?>
<?php if($lead&&$lead['source']==='website'):?><div class="pm-lead-notification mb-3"><i class="fa-regular fa-envelope" aria-hidden="true"></i><span><strong>Notificação por e-mail:</strong> <?= $esc(Lead::NOTIFICATIONS[$lead['notification']]) ?>. A solicitação está salva no painel.</span></div><?php endif;?>
<?php if($lead&&AdminAuth::can('clients.manage')):$linkedClient=\App\Models\Client::forLead($id);?>
<section class="pm-card mb-3"><div class="pm-lead-heading"><div><h2 class="h5 mb-1">Cliente vinculado</h2><p class="pm-muted small mb-0"><?= $linkedClient?$esc($linkedClient['name'].' · '.\App\Models\Client::ref((int)$linkedClient['id'])):'Converta o atendimento em um cadastro de cliente.' ?></p></div><?php if($linkedClient):?><a class="btn btn-outline-info" href="<?= $esc(base_url('admin/cliente?id='.$linkedClient['id'])) ?>">Ver cliente</a><?php elseif(\App\Models\Client::eligible($id)):?><a class="btn btn-primary" href="<?= $esc(base_url('admin/cliente?lead_id='.$id)) ?>">Converter em cliente</a><?php else:?><span class="small pm-muted">Disponível após conversão ou aceite.</span><?php endif;?></div></section>
<?php endif;?>
<div class="pm-lead-detail-grid">
 <div class="min-w-0">
 <form action="<?= $esc(base_url('admin/lead/salvar')) ?>" method="post">
 <input type="hidden" name="_csrf" value="<?= $esc($token) ?>"><input type="hidden" name="id" value="<?= $id?:'' ?>"><input type="hidden" name="revision" value="<?= $lead?(int)$lead['revision']:'' ?>">
 <section class="pm-card mb-3">
 <h2 class="h5 mb-3">Dados do contato</h2>
 <div class="pm-lead-form-grid">
 <?php foreach(['name'=>['Nome *','text',120,true],'company'=>['Empresa','text',160,false],'email'=>['E-mail','email',254,false],'phone'=>['Telefone / WhatsApp','tel',35,false]] as $key=>[$label,$type,$max,$required]):?>
 <div><label for="lead-<?= $esc($key) ?>" class="form-label"><?= $esc($label) ?></label><input class="form-control" id="lead-<?= $esc($key) ?>" type="<?= $esc($type) ?>" name="<?= $esc($key) ?>" value="<?= $esc($values[$key]??'') ?>" maxlength="<?= $max ?>" <?= $required?'required minlength="2"':'' ?> <?= $key==='phone'?'placeholder="+55 (81) 90000-0000"':'' ?>></div>
 <?php endforeach;?>
 <div class="pm-lead-wide small pm-muted">Informe e-mail ou telefone. Use +DDI e DDD no telefone para habilitar o botão WhatsApp.</div>
 <div><label for="lead-service" class="form-label">Serviço de interesse</label><input class="form-control" id="lead-service" name="service" maxlength="100" list="lead-services" value="<?= $esc($values['service']??'') ?>"><datalist id="lead-services"><?php foreach($serviceChoices as $v):?><option value="<?= $esc($v) ?>"><?php endforeach;?><option value="Outros"></datalist></div>
 <?php if(!$lead):?><div><label for="lead-source" class="form-label">Canal de origem *</label><select class="form-select" id="lead-source" name="source" required><?php foreach(Lead::SOURCES as $v=>$label):if($v==='website')continue;?><option value="<?= $esc($v) ?>" <?= $values['source']===$v?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach;?></select></div><?php endif;?>
 <div class="pm-lead-wide"><label for="lead-message" class="form-label">Descrição da solicitação *</label><textarea class="form-control" id="lead-message" name="message" required maxlength="3000" rows="5"><?= $esc($values['message']??'') ?></textarea></div>
 </div>
 </section>
 <section class="pm-card mb-3">
 <h2 class="h5 mb-3">Acompanhamento</h2>
 <div class="pm-lead-form-grid">
 <?php foreach(['status'=>['Status',Lead::STATUSES],'priority'=>['Prioridade',Lead::PRIORITIES]] as $key=>[$label,$options]):?>
 <div><label for="lead-<?= $esc($key) ?>" class="form-label"><?= $esc($label) ?></label><select id="lead-<?= $esc($key) ?>" name="<?= $esc($key) ?>" class="form-select"><?php foreach($options as $v=>$label):?><option value="<?= $esc($v) ?>" <?= ($values[$key]??'')===$v?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach;?></select></div>
 <?php endforeach;?>
 <div><label for="lead-owner" class="form-label">Responsável</label><select id="lead-owner" name="assigned_to" class="form-select"><option value="">Sem responsável</option><?php foreach($owners as $u):$isCurrent=$lead&&(int)$lead['assigned_to']===(int)$u['id'];if(!Lead::eligible($u)&&!$isCurrent)continue;?><option value="<?= (int)$u['id'] ?>" <?= (string)($values['assigned_to']??'')===(string)$u['id']?'selected':'' ?>><?= $esc($u['name'].(!Lead::eligible($u)?' (indisponível)':'')) ?></option><?php endforeach;?></select></div>
 <div><label for="lead-follow-up" class="form-label">Próximo retorno</label><input class="form-control" id="lead-follow-up" type="date" min="1000-01-01" max="9999-12-31" name="follow_up" value="<?= $esc($values['follow_up']??'') ?>"><div class="form-text">Convertido ou perdido encerra o retorno agendado.</div></div>
 </div>
 </section>
 <div class="pm-lead-actions mb-4"><a href="<?= $esc(base_url('admin/leads')) ?>" class="btn btn-outline-secondary">Voltar</a><button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i> <?= $lead?'Salvar alterações':'Cadastrar solicitação' ?></button></div>
 </form>
 </div>
 <?php if($lead):?>
 <div class="min-w-0">
 <section class="pm-card mb-3">
 <h2 class="h5 mb-3">Registrar interação</h2>
 <form action="<?= $esc(base_url('admin/lead/interacao')) ?>" method="post">
 <input type="hidden" name="_csrf" value="<?= $esc($token) ?>"><input type="hidden" name="id" value="<?= $id ?>">
 <label for="interaction-type" class="form-label">Tipo</label><select id="interaction-type" name="event_type" class="form-select mb-3"><?php foreach(Lead::NOTES as $v=>$label):?><option value="<?= $esc($v) ?>" <?= ($note['event_type']??'')===$v?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach;?></select>
 <label for="interaction-description" class="form-label">Relato do atendimento *</label><textarea id="interaction-description" class="form-control mb-3" name="description" required maxlength="3000" rows="4" placeholder="Ex.: cliente solicitou retorno após analisar o orçamento."><?= $esc($note['description']??'') ?></textarea>
 <button class="btn btn-primary w-100" type="submit"><i class="fa-solid fa-plus me-1"></i> Registrar no histórico</button>
 <p class="small pm-muted mt-2 mb-0">Registro interno; não envia mensagem ao cliente.</p>
 </form>
 </section>
 <section class="pm-card mb-3" id="historico">
 <div class="pm-lead-heading mb-3"><h2 class="h5 mb-0">Histórico</h2><span class="pm-muted small"><?= (int)$timeline['total'] ?> registro(s)</span></div>
 <ol class="pm-timeline"><?php foreach($timeline['items'] as $event):?>
 <li><div class="pm-timeline-dot" aria-hidden="true"><i class="fa-solid <?= in_array($event['event_type'],array_keys(Lead::NOTES),true)?'fa-comment':'fa-clock-rotate-left' ?>"></i></div><div class="min-w-0"><div class="fw-semibold"><?= $esc(Lead::EVENTS[$event['event_type']]) ?></div><div class="small pm-muted"><?= $esc($event['actor_name']) ?> · <?= $esc(Lead::dateTime($event['created_at'])) ?></div><p class="pm-timeline-text mb-0 mt-2"><?= $esc($event['description']) ?></p></div></li>
 <?php endforeach;?></ol>
 <?php if($timeline['pages']>1):?><nav class="pm-pagination pm-lead-pages" aria-label="Paginação do histórico"><?php if($timeline['page']>1):?><a href="<?= $esc($detail.'&history_page='.($timeline['page']-1).'#historico') ?>">Anterior</a><?php endif;?><span><?= (int)$timeline['page'] ?> / <?= (int)$timeline['pages'] ?></span><?php if($timeline['page']<$timeline['pages']):?><a href="<?= $esc($detail.'&history_page='.($timeline['page']+1).'#historico') ?>">Próxima</a><?php endif;?></nav><?php endif;?>
 </section>
 <?php if(AdminAuth::can('proposals.manage')):?>
<section class="pm-card mb-3"><div class="pm-lead-heading mb-3"><h2 class="h5 mb-0">Propostas comerciais</h2><a class="btn btn-primary btn-sm" href="<?= $esc(base_url('admin/proposta?lead_id='.$id)) ?>">Nova proposta</a></div>
<?php $linked=\App\Models\Proposal::forLead($id);if(!$linked):?><p class="small pm-muted">Nenhuma proposta vinculada.</p><?php endif;?>
<?php foreach($linked as $quote):$stage=\App\Models\Proposal::effective($quote);?><div class="pm-proposal-linked"><div><a class="pm-link fw-semibold" href="<?= $esc(base_url('admin/proposta?id='.(int)$quote['id'])) ?>"><?= $esc(\App\Models\Proposal::ref((int)$quote['id'])) ?> · <?= $esc($quote['title']) ?></a><div class="small pm-muted"><?= $esc(\App\Models\Proposal::money((int)$quote['total_cents'])) ?></div></div><span class="pm-pill pm-proposal-<?= $esc($stage) ?>"><?= $esc(\App\Models\Proposal::STATUSES[$stage]) ?></span></div><?php endforeach;?>
<a class="pm-link small" href="<?= $esc(base_url('admin/propostas?lead_id='.$id)) ?>">Ver todas</a></section>
<?php endif;?>
<?php if(AdminAuth::can('leads.delete')):?><section class="pm-card pm-lead-danger">
 <h2 class="h6">Excluir solicitação</h2><p class="small pm-muted">A exclusão é definitiva e remove também o histórico apenas se não houver propostas vinculadas.</p>
 <form action="<?= $esc(base_url('admin/lead/excluir')) ?>" method="post">
 <input type="hidden" name="_csrf" value="<?= $esc($token) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="revision" value="<?= (int)$lead['revision'] ?>">
 <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="confirm" value="1" id="confirm-delete-lead" required><label for="confirm-delete-lead" class="form-check-label small">Confirmo a exclusão definitiva.</label></div>
 <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash me-1"></i> Excluir solicitação</button>
 </form></section><?php endif;?>
 </div>
 <?php endif;?>
</div>
<?php $content=ob_get_clean();require __DIR__.'/layout.php';?>
