<?php
use App\Models\{RecurringService as Service,Lead};
require __DIR__.'/helpers.php';$title='Meu serviço';$active='services';$id=(int)$service['id'];ob_start();?>
<div class="sup pm-services"><header class="sup-head"><div><a href="<?= $url('servicos') ?>">← Meus serviços</a><h1><?= $e($service['title']) ?></h1><p><?= $e(Service::KINDS[$service['kind']].' · '.Service::ref($id)) ?></p></div><?= $statePill($service) ?></header>
<div class="pm-srv-stats pm-srv-detail-stats"><div><small><?= $service['status']==='active'?'Próxima renovação':'Data de referência' ?></small><strong><?= $e(Lead::date($service['next_due'])) ?></strong></div><div><small>Valor por ciclo</small><strong><?= $e($money($service['charge_cents'])) ?></strong></div><div><small>Periodicidade</small><strong><?= $e(Service::CYCLES[(int)$service['cycle_months']]) ?></strong></div><div><small>Início</small><strong><?= $e(Lead::date($service['start_date'])) ?></strong></div></div>
<section class="sup-card"><h2>Informações do serviço</h2><?php if($service['resource_label']!==''):?><p><?= $e($service['resource_label']) ?></p><?php endif;?><?php if($service['public_note']!==''):?><p class="sup-body"><?= $e($service['public_note']) ?></p><?php endif;?><p>Para solicitar alterações ou tratar da renovação, entre em contato com nossa equipe.</p><a class="sup-btn secondary" href="<?= $url('solicitacoes') ?>">Central de solicitações</a></section>
<section class="sup-card"><h2>Histórico de renovações</h2><?php require __DIR__.'/renewals.php';?></section>
</div><?php $content=ob_get_clean();require $layout;?>
