<?php if($history):?>
<section class="pm-card mb-3"><h2 class="h5">Histórico <span class="small pm-muted">(<?= (int)$history['total'] ?>)</span></h2>
<?php foreach($history['items'] as $h):?><div class="pm-proposal-linked"><div><div class="fw-semibold"><?= $esc($h['actor_name']) ?></div><div class="small pm-muted"><?= $esc(\App\Models\Lead::dateTime($h['created_at'])) ?></div><div class="pm-crm-text mt-1"><?= $esc($h['description']) ?></div></div></div><?php endforeach;?>
<?php $paging=$history;$pagePath=$historyPath;require __DIR__.'/crm-pages.php';?></section>
<?php endif;?>
