<?php
use App\Models\{RecurringService as Service,Finance,Lead};
require __DIR__.'/helpers.php';
$title=$portal?'Meus serviços':'Serviços recorrentes e renovações';$active='services';ob_start();?>
<div class="sup pm-services">
 <header class="sup-head"><div><h1><?= $e($title) ?></h1><p><?= $portal?'Consulte seus serviços compartilhados e as próximas renovações.':'Acompanhe contratos recorrentes, hospedagens, domínios e manutenção.' ?></p></div><?php if(!$portal):?><a class="sup-btn" href="<?= $url('servico/novo',['client_id'=>$filters['client_id'],'contract_id'=>$filters['contract_id']]) ?>">+ Novo serviço</a><?php endif;?></header>
 <?php $notices();?>
 <?php if(!$portal):?>
 <div class="pm-srv-stats">
 <a href="<?= $url('servicos') ?>"><small>Receita mensal estimada (MRR)</small><strong><?= $e($money($stats['mrr'])) ?></strong></a>
 <a href="<?= $url('servicos') ?>"><small>Receita anual projetada (ARR)</small><strong><?= $e($money($stats['arr'])) ?></strong></a>
 <div><small>Custo mensal estimado</small><strong><?= $e($money($stats['cost_month'])) ?></strong></div>
 <div><small>Margem bruta prevista / mês</small><strong><?= $e($money($stats['mrr']-$stats['cost_month'])) ?></strong></div>
 <div><small>Serviços ativos</small><strong><?= $stats['total'] ?></strong></div>
 <a href="<?= $url('servicos',['status'=>'due']) ?>"><small>Renovam em até 30 dias</small><strong><?= $stats['due'] ?></strong></a>
 <a href="<?= $url('servicos',['status'=>'overdue']) ?>"><small>Renovações atrasadas</small><strong class="pm-srv-warn"><?= $stats['overdue'] ?></strong></a>
 </div>
 <p class="pm-srv-muted">Indicadores da carteira ativa já iniciada, inclusive atrasos. Valores normalizados pela periodicidade, não são receitas recebidas nem lucro contábil. Os filtros afetam somente a lista.</p>
 <?php if($stats['breakdown']):?><section class="sup-card pm-srv-breakdown"><h2>Receita mensal estimada por serviço</h2>
 <?php foreach($stats['breakdown'] as $b):?><div class="pm-srv-break-row"><span><?= $e(Service::KINDS[$b['kind']]) ?> <small>(<?= $b['total'] ?>)</small></span><progress max="<?= max(1,$stats['mrr'],$b['mrr']) ?>" value="<?= $b['mrr'] ?>" aria-label="<?= $e(Service::KINDS[$b['kind']]) ?>"></progress><strong><?= $e($money($b['mrr'])) ?></strong></div><?php endforeach;?></section><?php endif;endif;?>
 <form method="get" action="<?= $url('servicos') ?>" class="sup-card pm-srv-filters">
 <label>Pesquisar<input name="q" maxlength="180" placeholder="<?= $portal?'Serviço ou identificador':'Serviço, cliente, fornecedor ou ID' ?>" value="<?= $e($filters['q']) ?>"></label>
 <label>Tipo<select name="kind"><?php $opt([''=>'Todos']+Service::KINDS,$filters['kind']);?></select></label>
 <label>Situação<select name="status"><?php $opt([''=>'Todas']+($portal?array_diff_key(Service::STATES,['inactive_client'=>1]):Service::STATES),$filters['status']);?></select></label>
 <?php if(!$portal):?><label>Responsável<select name="owner_id"><?php $owners=[''=>'Todos'];foreach($staff as $u)$owners[$u['id']]=$u['name'].(!$u['active']?' (inativo)':'');$opt($owners,$filters['owner_id']);?></select></label><?php endif;?>
 <?php if($filters['client_id']):?><input type="hidden" name="client_id" value="<?= $filters['client_id'] ?>"><?php endif;?>
 <?php if($filters['contract_id']):?><input type="hidden" name="contract_id" value="<?= $filters['contract_id'] ?>"><?php endif;?>
 <div class="sup-actions"><button class="sup-btn">Filtrar</button><a href="<?= $url('servicos') ?>">Limpar</a></div></form>
 <?php if($clientFilter||$contractFilter):?><p class="pm-srv-muted">Filtro: <?= $clientFilter?$e($clientFilter['name']):'' ?><?= $contractFilter?' · '.$e($contractFilter['title']):'' ?></p><?php endif;?>
 <section class="sup-card pm-srv-list"><div class="sup-head"><h2>Serviços</h2><small><?= $listing['total'] ?> registro(s)</small></div>
 <?php foreach($listing['items'] as $r):?><a class="sup-ticket pm-srv-ticket" href="<?= $url('servico',['id'=>$r['id']]) ?>"><div><small><?= $e(Service::ref((int)$r['id']).' · '.Service::KINDS[$r['kind']]) ?></small><strong><?= $e($r['title']) ?></strong><p><?= $portal?$e($r['resource_label']):$e($r['client_name'].($r['resource_label']!==''?' · '.$r['resource_label']:'')) ?></p><?php if(!$portal&&!empty($r['owner_name'])):?><small><?= $e($r['owner_name']) ?></small><?php endif;?></div><div><small><?= $r['status']==='active'?'Próxima renovação':'Data de referência' ?></small><strong><?= $e(Lead::date($r['next_due'])) ?></strong><small><?= $e(Service::CYCLES[(int)$r['cycle_months']]) ?></small></div><div><small>Valor por ciclo</small><strong><?= $e($money($r['charge_cents'])) ?></strong></div><div><?= $statePill($r) ?><?php if(!$portal&&!empty($r['portal_visible'])):?><small>Compartilhado</small><?php endif;?></div></a><?php endforeach;?>
 <?php if(!$listing['items']):?><p class="pm-srv-empty">Nenhum serviço encontrado.</p><?php endif;?>
 <?php $pages($listing,'servicos',$filters);?>
 </section>
</div>
<?php $content=ob_get_clean();require $layout;?>
