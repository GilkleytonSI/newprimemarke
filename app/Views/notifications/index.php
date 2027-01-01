<?php
use App\Core\Csrf;
use App\Models\Notification;
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$csrf=Csrf::token();$title='Notificações';$active='notifications';
$url=base_url($root);$action=base_url($root.'/acao');
$format=static function(string $date,bool $due):string{
    if($due)return substr($date,8,2).'/'.substr($date,5,2).'/'.substr($date,0,4);
    try{return (new DateTimeImmutable($date,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Fortaleza'))->format('d/m/Y H:i');}catch(Throwable $e){return substr($date,0,10);}
};
ob_start();?>
<section class="pm-notify">
  <div class="pm-n-head">
    <div><h1>Central de notificações</h1><p>Acompanhe novidades, prazos e atividades importantes.</p></div>
    <?php if($stats['unread']>0):?><form method="post" action="<?= $esc($action) ?>">
      <input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>"><input type="hidden" name="action" value="all">
      <button type="submit" class="pm-n-button pm-n-secondary">Marcar todas como lidas</button>
    </form><?php endif;?>
  </div>
  <?php if(!empty($flash['message'])):?><div class="pm-n-message <?= ($flash['type']??'')==='error'?'pm-n-error':'' ?>" role="status"><?= $esc($flash['message']) ?></div><?php endif;?>
  <div class="pm-n-stats">
    <div><span>Não lidas</span><strong><?= (int)$stats['unread'] ?></strong></div>
    <div><span>Alta prioridade não lidas</span><strong class="pm-n-high-text"><?= (int)$stats['high'] ?></strong></div>
    <div><span>Disponíveis</span><strong><?= (int)$stats['total'] ?></strong></div>
  </div>
  <form class="pm-n-filters" method="get" action="<?= $esc($url) ?>">
    <label>Módulo<select name="module"><option value="">Todos</option><?php foreach($modules as $key=>$label):?><option value="<?= $esc($key) ?>" <?= $module===$key?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach;?></select></label>
    <label>Prioridade<select name="priority"><option value="">Todas</option><?php foreach(Notification::PRIORITIES as $key=>$label):?><option value="<?= $esc($key) ?>" <?= $priority===$key?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach;?></select></label>
    <label>Situação<select name="status"><option value="">Todas</option><option value="unread" <?= $status==='unread'?'selected':'' ?>>Não lidas</option><option value="read" <?= $status==='read'?'selected':'' ?>>Lidas</option></select></label>
    <button class="pm-n-button" type="submit">Filtrar</button><a class="pm-n-clear" href="<?= $esc($url) ?>">Limpar</a>
  </form>
  <div class="pm-n-list">
    <div class="pm-n-list-title"><h2>Notificações</h2><span><?= (int)$matched ?> encontradas</span></div>
    <?php foreach($items as $item):?><article class="pm-n-item <?= $item['read']?'pm-n-read':'pm-n-unread' ?>">
      <span class="pm-n-dot" aria-label="<?= $item['read']?'Lida':'Não lida' ?>"></span>
      <div class="pm-n-copy">
        <div class="pm-n-tags"><span><?= $esc($modules[$item['module']]) ?></span><span class="pm-n-priority pm-n-<?= $esc($item['priority']) ?>"><?= $esc(Notification::PRIORITIES[$item['priority']]) ?></span></div>
        <h3><?= $esc($item['title']) ?></h3>
        <?php if($item['detail']!==''):?><p><?= $esc($item['detail']) ?></p><?php endif;?>
        <small><?= $item['due']?'Prazo: ':'' ?><?= $esc($format($item['date'],$item['due'])) ?> · <?= $item['read']?'Lida':'Não lida' ?></small>
      </div>
      <div class="pm-n-actions">
        <form method="post" action="<?= $esc($action) ?>"><input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>"><input type="hidden" name="key" value="<?= $esc($item['key']) ?>">
          <button class="pm-n-button pm-n-small" type="submit" name="action" value="open">Abrir</button>
          <button class="pm-n-button pm-n-secondary pm-n-small" type="submit" name="action" value="<?= $item['read']?'unread':'read' ?>"><?= $item['read']?'Não lida':'Marcar lida' ?></button>
        </form>
      </div>
    </article><?php endforeach;?>
    <?php if(!$items):?><div class="pm-n-empty"><strong>Nenhuma notificação encontrada.</strong><p>Novas atividades e alertas de prazo aparecerão aqui.</p><a class="pm-n-clear" href="<?= $esc($url) ?>">Ver todas</a></div><?php endif;?>
  </div>
  <?php if($pages>1):?><nav class="pm-n-pages" aria-label="Paginação">
    <?php if($page>1):?><a class="pm-n-button pm-n-secondary" href="<?= $esc($url.'?'.http_build_query(['module'=>$module,'priority'=>$priority,'status'=>$status,'page'=>$page-1])) ?>">Anterior</a><?php endif;?>
    <span>Página <?= (int)$page ?> de <?= (int)$pages ?></span>
    <?php if($page<$pages):?><a class="pm-n-button pm-n-secondary" href="<?= $esc($url.'?'.http_build_query(['module'=>$module,'priority'=>$priority,'status'=>$status,'page'=>$page+1])) ?>">Próxima</a><?php endif;?>
  </nav><?php endif;?>
  <details class="pm-n-preferences"><summary>Preferências de notificações</summary>
    <p>Escolha quais módulos aparecem na sua central e no contador. Essa configuração é pessoal.</p>
    <form method="post" action="<?= $esc($action) ?>">
      <input type="hidden" name="_csrf" value="<?= $esc($csrf) ?>"><input type="hidden" name="action" value="preferences">
      <div class="pm-n-pref-grid"><?php foreach($modules as $key=>$label):?><label><input type="checkbox" name="enabled[]" value="<?= $esc($key) ?>" <?= $preferences[$key]?'checked':'' ?>><?= $esc($label) ?></label><?php endforeach;?></div>
      <button class="pm-n-button" type="submit">Salvar preferências</button>
    </form>
  </details>
  <p class="pm-n-note">Atividades dos últimos 90 dias e alertas ainda ativos. O histórico completo permanece nos módulos de origem. As notificações são atualizadas ao acessar a central.</p>
</section>
<?php $content=ob_get_clean();require dirname(__DIR__).($isPortal?'/portal/layout.php':'/admin/layout.php');?>
