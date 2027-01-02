<?php
// Parent defines the scope; portal result set intentionally excludes private fields.
foreach($renewals['items'] as $r):?>
<article class="pm-srv-renew-row"><div><strong>Competência <?= $e(\App\Models\Lead::date($r['cycle_due'])) ?></strong><small>Renovada em <?= $e(\App\Models\Lead::date($r['renewed_on'])) ?> · Próxima <?= $e(\App\Models\Lead::date($r['next_due'])) ?></small></div><div><strong><?= $e($money($r['charge_cents'])) ?></strong><small><?= $e(\App\Models\RecurringService::CYCLES[(int)$r['cycle_months']]) ?></small><?php if(!$portal):?><small>Custo: <?= $e($money($r['cost_cents'])) ?></small><?php endif;?></div><div class="sup-actions">
<?php if($r['receivable_id']):?><a href="<?= $url('financeiro/cobranca',['id'=>$r['receivable_id']]) ?>"><?= $e(\App\Models\Finance::ref((int)$r['receivable_id'])) ?></a><?php if(!$portal):?><small><?= $r['charge_mode']==='generate'?'Gerada':'Vinculada' ?></small><?php endif;?><?php else:?><small>Sem cobrança vinculada</small><?php endif;?>
<?php if(!$portal&&$r['payable_id']):?><a href="<?= $url('financeiro/despesa',['id'=>$r['payable_id']]) ?>"><?= $e(\App\Models\Expense::ref((int)$r['payable_id'])) ?></a><small><?= $r['expense_mode']==='generate'?'Gerada':'Vinculada' ?></small><?php endif;?></div>
<?php if(!$portal&&$r['note']!==''):?><p class="pm-srv-wide"><?= $e($r['note']) ?></p><?php endif;?></article>
<?php endforeach;if(!$renewals['items']):?><p class="pm-srv-empty">Nenhuma renovação registrada.</p><?php endif;$pages($renewals,'servico',['id'=>$id]);?>
