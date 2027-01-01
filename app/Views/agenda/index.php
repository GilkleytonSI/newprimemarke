<?php
use App\Models\Agenda;
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$title=$isPortal?'Minha agenda':'Agenda comercial e operacional';$active='agenda';$url=base_url($root);
$monthKey=$month->format('Y-m');$monthNames=['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
$link=static function(array $changes=[])use($url,$filters,$monthKey,$day):string {return $url.'?'.http_build_query(array_merge($filters,['month'=>$monthKey,'day'=>$day?$day->format('Y-m-d'):'','page'=>1],$changes));};
$displayDate=static fn($v)=>substr($v,8,2).'/'.substr($v,5,2).'/'.substr($v,0,4);
$start=$month->modify('-'.((int)$month->format('N')-1).' days');$last=$month->modify('last day of this month');$last=$last->modify('+'.(7-(int)$last->format('N')).' days');
ob_start();?>
<section class="pm-ag">
 <div class="pm-ag-head"><div><h1><?= $esc($title) ?></h1><p><?= $isPortal?'Acompanhe seus compromissos compartilhados e prazos disponíveis.':'Organize reuniões, retornos comerciais, tarefas e prazos da operação.' ?></p></div>
 <?php if(!$isPortal):?><a class="pm-ag-btn" href="<?= $esc(base_url($root.'/evento?date='.($day?$day->format('Y-m-d'):($monthKey===substr($today,0,7)?$today:$monthKey.'-01')))) ?>">+ Novo compromisso</a><?php endif;?></div>
 <div class="pm-ag-stats"><div><small>Itens no mês</small><strong><?= $stats['total'] ?></strong></div><div><small>Hoje neste mês</small><strong><?= $stats['today'] ?></strong></div><div><small>Em aberto</small><strong><?= $stats['open'] ?></strong></div><div><small>Concluídos</small><strong><?= $stats['done'] ?></strong></div></div>
 <form class="pm-ag-panel pm-ag-filters" method="get" action="<?= $esc($url) ?>">
  <label>Mês<input type="month" name="month" value="<?= $esc($monthKey) ?>" min="2000-01" max="2100-12"></label>
  <?php foreach(['source'=>['Origem',$sources],'status'=>['Situação',$statusOptions],'kind'=>['Tipo',Agenda::KINDS],'priority'=>['Prioridade',Agenda::PRIORITIES]] as $k=>[$label,$options]):?>
  <label><?= $esc($label) ?><select name="<?= $esc($k) ?>"><option value="">Todos</option><?php foreach($options as $v=>$name):?><option value="<?= $esc($v) ?>" <?= $filters[$k]===$v?'selected':'' ?>><?= $esc($name) ?></option><?php endforeach;?></select></label>
  <?php endforeach;?>
  <?php if(!$isPortal):?><label>Responsável<select name="owner"><option value="0">Todos</option><?php foreach($users as $u):?><option value="<?= (int)$u['id'] ?>" <?= $filters['owner']===(int)$u['id']?'selected':'' ?>><?= $esc($u['name'].(!$u['active']?' (inativo)':'')) ?></option><?php endforeach;?></select></label><?php endif;?>
  <button class="pm-ag-btn" type="submit">Filtrar</button><a href="<?= $esc($url.'?month='.$monthKey) ?>">Limpar filtros</a>
 </form>
 <?php if($truncated):?><p class="pm-ag-warning">Há mais de 500 registros em uma das origens. Selecione filtros para refinar a consulta.</p><?php endif;?>
 <div class="pm-ag-panel pm-ag-calendar">
 <div class="pm-ag-cal-head"><div><h2><?= $esc($monthNames[(int)$month->format('n')-1].' de '.$month->format('Y')) ?></h2><small>Selecione um dia para ver os itens.</small></div><nav aria-label="Navegação mensal">
 <a class="pm-ag-btn pm-ag-secondary" aria-label="Mês anterior" href="<?= $esc($link(['month'=>$month->modify('-1 month')->format('Y-m'),'day'=>''])) ?>">‹</a>
 <a class="pm-ag-btn pm-ag-secondary" href="<?= $esc($link(['month'=>substr($today,0,7),'day'=>$today])) ?>">Hoje</a>
 <a class="pm-ag-btn pm-ag-secondary" aria-label="Próximo mês" href="<?= $esc($link(['month'=>$month->modify('+1 month')->format('Y-m'),'day'=>''])) ?>">›</a>
 </nav></div>
 <div class="pm-ag-grid">
 <?php foreach(['Seg','Ter','Qua','Qui','Sex','Sáb','Dom'] as $weekday):?><div class="pm-ag-weekday"><?= $weekday ?></div><?php endforeach;?>
 <?php for($d=$start;$d<=$last;$d=$d->modify('+1 day')):$key=$d->format('Y-m-d');$in=$d->format('Y-m')===$monthKey;$entries=$days[$key]??[];?>
 <div class="pm-ag-day <?= !$in?'pm-ag-out':'' ?> <?= $key===$today?'pm-ag-today':'' ?> <?= $day&&$key===$day->format('Y-m-d')?'pm-ag-selected':'' ?>">
 <?php if($in):?><a class="pm-ag-daylink" aria-label="<?= $esc($displayDate($key).' · '.count($entries).' itens') ?>" href="<?= $esc($link(['day'=>$key])) ?>"><span><?= $d->format('j') ?></span><?php if($entries):?><small><?= count($entries) ?></small><?php endif;?></a>
 <div class="pm-ag-dayitems"><?php foreach(array_slice($entries,0,3) as $item):?><a class="pm-ag-chip <?= $item['source']==='manual'?'pm-ag-manual':'pm-ag-deadline' ?> <?= $item['status']==='cancelled'?'pm-ag-cancelled':'' ?>" href="<?= $esc(base_url($item['path'])) ?>" title="<?= $esc($item['title']) ?>"><?= $item['source']==='manual'&&substr($item['starts_at'],0,10)===$key?$esc(substr($item['starts_at'],11,5)).' ':'' ?><?= $esc($item['title']) ?></a><?php endforeach;?>
 <?php if(count($entries)>3):?><a class="pm-ag-more" href="<?= $esc($link(['day'=>$key])) ?>">+ <?= count($entries)-3 ?> itens</a><?php endif;?></div>
 <?php else:?><span class="pm-ag-daylink"><?= $d->format('j') ?></span><?php endif;?>
 </div><?php endfor;?>
 </div>
 <div class="pm-ag-legend"><span><i class="pm-ag-manual"></i>Compromisso</span><span><i class="pm-ag-deadline"></i>Prazo automático</span><span class="pm-ag-mobile-hint">Números indicam quantos itens há no dia.</span></div></div>
 <div class="pm-ag-panel pm-ag-list"><div class="pm-ag-cal-head"><div><h2><?= $day?'Dia '.$esc($displayDate($day->format('Y-m-d'))):'Itens do mês' ?></h2><small><?= $matched ?> registro(s)</small></div><div class="pm-ag-actions"><?php if($day):?><a href="<?= $esc($link(['day'=>''])) ?>">Ver mês inteiro</a><?php if(!$isPortal):?><a class="pm-ag-btn pm-ag-secondary" href="<?= $esc(base_url('admin/agenda/evento?date='.$day->format('Y-m-d'))) ?>">+ Agendar neste dia</a><?php endif;endif;?></div></div>
 <?php foreach($items as $item):$manual=$item['source']==='manual';$late=in_array($item['status'],['scheduled','confirmed','deadline'],true)&&($manual?$item['ends_at']<Agenda::now()->format('Y-m-d H:i:s'):substr($item['starts_at'],0,10)<$today);?>
 <article class="pm-ag-row"><div class="pm-ag-date"><strong><?= $esc(substr($item['starts_at'],8,2).'/'.substr($item['starts_at'],5,2)) ?></strong><small><?= $manual?$esc(substr($item['starts_at'],11,5)):'Dia inteiro' ?></small></div><div class="pm-ag-copy"><div class="pm-ag-tags"><span class="<?= $manual?'pm-ag-manual':'pm-ag-deadline' ?>"><?= $esc($manual?Agenda::KINDS[$item['kind']]:Agenda::SOURCES[$item['source']]) ?></span><span class="pm-ag-status"><?= $esc($statusOptions[$item['status']]) ?></span><?php if($late):?><span class="pm-ag-red">Em atraso</span><?php endif;?><?php if($manual&&$item['priority']==='high'):?><span class="pm-ag-red">Alta prioridade</span><?php endif;?><?php if(!$isPortal&&$manual&&!empty($item['portal_visible'])):?><span class="pm-ag-status">Compartilhado*</span><?php endif;?></div><h3><a href="<?= $esc(base_url($item['path'])) ?>"><?= $esc($item['title']) ?></a></h3><?php if($manual):?><small>Até <?= $esc($displayDate($item['ends_at']).' às '.substr($item['ends_at'],11,5)) ?><?= !$isPortal&&!empty($item['owner_name'])?' · '.$esc($item['owner_name']):'' ?></small><?php endif;?></div><a class="pm-ag-btn pm-ag-secondary pm-ag-open" href="<?= $esc(base_url($item['path'])) ?>"><?= $manual?($isPortal?'Detalhes':'Editar'):'Abrir origem' ?></a></article>
 <?php endforeach;?>
 <?php if(!$items):?><div class="pm-ag-empty">Nenhum item encontrado para este período e filtros.</div><?php endif;?>
 <?php if($pages>1):?><nav class="pm-ag-pages" aria-label="Paginação"><?php if($page>1):?><a class="pm-ag-btn pm-ag-secondary" href="<?= $esc($link(['page'=>$page-1])) ?>">Anterior</a><?php endif;?>Página <?= $page ?> de <?= $pages ?><?php if($page<$pages):?><a class="pm-ag-btn pm-ag-secondary" href="<?= $esc($link(['page'=>$page+1])) ?>">Próxima</a><?php endif;?></nav><?php endif;?>
 </div>
 <p class="pm-ag-note">Horários de Brasília (UTC−3). Os prazos automáticos são somente para consulta; altere-os no módulo de origem. Tipo e prioridade filtram apenas compromissos.<?= !$isPortal?' *A publicação exige que o vínculo continue disponível ao cliente.':'' ?></p>
</section>
<?php $content=ob_get_clean();require dirname(__DIR__).($isPortal?'/portal/layout.php':'/admin/layout.php');?>
