<?php
use App\Core\Csrf;
use App\Models\Agenda;
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$title=(int)$event['id']?'Editar compromisso':'Novo compromisso';$active='agenda';
$val=static fn($k)=>$esc($event[$k]??'');
$dt=static fn($k)=>$esc(str_replace(' ','T',substr((string)($event[$k]??''),0,16)));
ob_start();?>
<section class="pm-ag">
 <div class="pm-ag-head"><div><a href="<?= $esc(base_url('admin/agenda')) ?>">‹ Voltar à agenda</a><h1><?= $esc($title) ?></h1><p>Cadastre reuniões, tarefas, entregas e retornos comerciais.</p></div></div>
 <?php if($error):?><p class="pm-ag-warning" role="alert"><?= $esc($error) ?></p><?php endif;?>
 <?php if($saved):?><p class="pm-ag-success" role="status">Compromisso salvo com sucesso.</p><?php endif;?>
 <form method="post" action="<?= $esc(base_url('admin/agenda/salvar')) ?>" class="pm-ag-edit">
 <input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>"><input type="hidden" name="id" value="<?= (int)$event['id'] ?>"><input type="hidden" name="revision" value="<?= (int)$event['revision'] ?>">
 <section class="pm-ag-panel"><h2>Dados do compromisso</h2><div class="pm-ag-formgrid">
 <label class="pm-ag-wide">Título interno<input name="title" maxlength="160" value="<?= $val('title') ?>" required></label>
 <?php foreach(['kind'=>['Tipo',Agenda::KINDS],'priority'=>['Prioridade',Agenda::PRIORITIES],'status'=>['Situação',Agenda::STATUSES],'reminder_days'=>['Lembrete',Agenda::REMINDERS]] as $k=>[$label,$options]):?>
 <label><?= $esc($label) ?><select name="<?= $esc($k) ?>" required><?php foreach($options as $v=>$name):?><option value="<?= $esc($v) ?>" <?= (string)($event[$k]??'')===(string)$v?'selected':'' ?>><?= $esc($name) ?></option><?php endforeach;?></select></label><?php endforeach;?>
 <label>Início<input name="starts_at" type="datetime-local" min="2000-01-01T00:00" max="2100-12-31T23:59" value="<?= $dt('starts_at') ?>" required></label>
 <label>Fim<input name="ends_at" type="datetime-local" min="2000-01-01T00:00" max="2100-12-31T23:59" value="<?= $dt('ends_at') ?>" required></label>
 <label>Responsável<select name="assigned_to"><option value="">Sem responsável</option><?php foreach($users as $u):if(!$u['active']&&(string)$event['assigned_to']!==(string)$u['id'])continue;?><option value="<?= (int)$u['id'] ?>" <?= (string)$event['assigned_to']===(string)$u['id']?'selected':'' ?>><?= $esc($u['name'].(!$u['active']?' (inativo)':'')) ?></option><?php endforeach;?></select></label>
 <label>Local ou modalidade<input name="location" maxlength="200" value="<?= $val('location') ?>" placeholder="Ex.: Google Meet ou escritório"></label>
 <label class="pm-ag-wide">Link da reunião (HTTPS)<input name="meeting_url" type="url" maxlength="500" value="<?= $val('meeting_url') ?>" placeholder="https://"></label>
 <label class="pm-ag-wide">Anotações internas<textarea name="internal_notes" rows="4" maxlength="5000"><?= $val('internal_notes') ?></textarea><small>As anotações nunca serão enviadas ao Portal do Cliente.</small></label>
 </div><p class="pm-ag-note">Horário de Brasília (UTC−3). Duração de até 7 dias. Lembretes aparecem na central a partir do dia configurado e enquanto o compromisso estiver aberto.</p></section>
 <section class="pm-ag-panel" data-agenda-refs="<?= $esc(base_url('admin/agenda/referencias')) ?>"><h2>Vínculo com outro módulo</h2>
 <label>Registro relacionado<select name="relation" id="pm-ag-relation"><option value="">Sem vínculo</option><?php foreach($refs as $type=>$rows):?><optgroup label="<?= $esc(Agenda::RELATIONS[$type]) ?>"><?php foreach($rows as $r):$v=$type.':'.$r['id'];?><option value="<?= $esc($v) ?>" <?= $event['relation']===$v?'selected':'' ?>><?= $esc('#'.$r['id'].' · '.$r['label']) ?></option><?php endforeach;?></optgroup><?php endforeach;?></select></label>
 <div class="pm-ag-ref-search" hidden><label>Módulo para buscar<select id="pm-ag-ref-type"><?php foreach(Agenda::RELATIONS as $type=>$label):?><option value="<?= $esc($type) ?>"><?= $esc($label) ?></option><?php endforeach;?></select></label><label>Buscar por nome, título ou ID<input type="search" id="pm-ag-ref-query" maxlength="120"></label><button type="button" class="pm-ag-btn pm-ag-secondary" id="pm-ag-ref-search">Buscar registros</button></div><small id="pm-ag-ref-message" aria-live="polite">A lista inicial exibe até 100 registros recentes de cada módulo.</small>
 </section>
 <section class="pm-ag-panel"><h2>Portal do Cliente</h2>
 <label class="pm-ag-check"><input type="checkbox" name="portal_visible" value="1" <?= !empty($event['portal_visible'])?'checked':'' ?>>Compartilhar este compromisso com o cliente vinculado</label>
 <p class="pm-ag-note">Só é possível compartilhar com cliente ativo; projetos, contratos e solicitações precisam estar disponíveis no portal. O local, o link da reunião, o horário, o tipo, a prioridade e a situação também serão exibidos. Leads e propostas são internos.</p><div class="pm-ag-formgrid">
 <label class="pm-ag-wide">Título para o cliente<input name="public_title" maxlength="160" value="<?= $val('public_title') ?>" placeholder="Ex.: Reunião de apresentação do projeto"></label>
 <label class="pm-ag-wide">Mensagem para o cliente<textarea name="public_note" rows="3" maxlength="3000"><?= $val('public_note') ?></textarea></label></div></section>
 <div class="pm-ag-actions"><button class="pm-ag-btn" type="submit">Salvar compromisso</button><a class="pm-ag-btn pm-ag-secondary" href="<?= $esc(base_url('admin/agenda')) ?>">Voltar</a></div>
 </form>
 <?php if((int)$event['id']):?><section class="pm-ag-panel"><h2>Histórico de alterações</h2><?php foreach($history as $h):?><div class="pm-ag-history"><strong><?= $esc($h['actor_name']) ?></strong><small><?= $esc((new DateTimeImmutable($h['created_at'],new DateTimeZone('UTC')))->setTimezone(Agenda::tz())->format('d/m/Y H:i')) ?></small><p><?= $esc($h['description']) ?></p></div><?php endforeach;?><?php if(!$history):?><p>Nenhuma alteração registrada.</p><?php endif;?><small>Últimas 100 movimentações.</small></section><?php endif;?>
</section>
<script src="<?= $esc(base_url('public/assets/js/agenda.js')) ?>" defer></script>
<?php $content=ob_get_clean();require dirname(__DIR__).'/admin/layout.php';?>
