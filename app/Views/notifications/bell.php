<?php
// Called solely from authenticated layouts; the count endpoint independently authenticates.
$pmBellRoot=$pmBellRoot??'admin/notificacoes';
?>
<a class="pm-n-bell" href="<?= $esc(base_url($pmBellRoot)) ?>" data-pm-notification-count="<?= $esc(base_url($pmBellRoot.'/contagem')) ?>" aria-label="Notificações" title="Central de notificações">
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
  <?php if($pmBellRoot==='portal/notificacoes'):?>Alertas<?php endif;?>
  <span class="pm-n-count" data-pm-count hidden></span>
</a>
