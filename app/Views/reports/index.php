<?php
use App\Models\ManagementReport as Report;
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$url=static fn($path)=>$e(base_url($path));
$reportUrl=static fn(array $params=[])=>$url('admin/relatorios'.($params?'?'.http_build_query($params):''));
$groups=[];foreach($defs as $r)$groups[$r['group']][]=$r;
$groupIcons=['Estratégico'=>'fa-chart-line','Financeiro'=>'fa-wallet','Comercial'=>'fa-briefcase','Operacional'=>'fa-list-check'];
$title='Central de relatórios';$active='reports';ob_start();
?>
<div class="mr">
 <header class="mr-heading"><div><h1 class="pm-heading"><?= $d?$e($d['name']):'Central de relatórios gerenciais' ?></h1><p class="pm-muted"><?= $d?$e($d['description']):'Consulte, filtre e exporte os dados da operação da PrimeMarke.' ?></p></div><div class="mr-actions"><?php if($d):?><a class="btn btn-outline-secondary" href="<?= $reportUrl() ?>"><i class="fa-solid fa-arrow-left me-1"></i> Todos os relatórios</a><?php else:?><a class="btn btn-outline-info" href="<?= $url('admin/dashboard-estrategico') ?>"><i class="fa-solid fa-chart-line me-1"></i> Dashboard estratégico</a><?php endif;?></div></header>
 <?php if($error!==''):?><div class="alert alert-danger" role="alert"><?= $e($error) ?></div><?php endif;?>
 <?php if(!$d):?>
 <div class="mr-overview">
  <div class="pm-card mr-overview-item"><span class="mr-overview-icon"><i class="fa-solid fa-folder-open" aria-hidden="true"></i></span><div><strong><?= count($defs) ?></strong><small>Relatórios disponíveis</small></div></div>
  <div class="pm-card mr-overview-item"><span class="mr-overview-icon mr-green"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i></span><div><strong>PDF</strong><small>Documento para impressão</small></div></div>
  <div class="pm-card mr-overview-item"><span class="mr-overview-icon mr-blue"><i class="fa-solid fa-file-csv" aria-hidden="true"></i></span><div><strong>CSV</strong><small>Dados para planilhas</small></div></div>
 </div>
 <?php foreach($groups as $group=>$items):?>
 <section class="mr-group"><div class="mr-group-head"><h2><i class="fa-solid <?= $e($groupIcons[$group]??'fa-folder') ?> me-2" aria-hidden="true"></i><?= $e($group) ?></h2><span><?= count($items) ?> relatório(s)</span></div>
  <div class="mr-cards"><?php foreach($items as $r):?><a class="pm-card mr-report" href="<?= $reportUrl(['report'=>$r['key']]) ?>"><span class="mr-report-icon"><i class="fa-solid <?= $e($r['icon']) ?>" aria-hidden="true"></i></span><div><h3><?= $e($r['name']) ?></h3><p><?= $e($r['description']) ?></p></div><i class="fa-solid fa-angle-right mr-arrow" aria-hidden="true"></i></a><?php endforeach;?></div>
 </section>
 <?php endforeach;?>
 <p class="mr-note"><i class="fa-solid fa-lock me-1" aria-hidden="true"></i> Relatórios de uso interno. A exportação utiliza os dados disponíveis no momento da consulta e não altera o banco.</p>
 <?php else:?>
 <section class="pm-card mr-filters">
  <div class="mr-section-head"><h2><i class="fa-solid fa-filter me-2" aria-hidden="true"></i> Filtros do relatório</h2><a class="mr-link" href="<?= $reportUrl(['report'=>$d['key']]) ?>">Limpar filtros</a></div>
  <form method="get" action="<?= $reportUrl() ?>" class="mr-filter-form">
   <label>Relatório<select class="form-select" data-mr-select name="report"><?php foreach($groups as $g=>$rows):?><optgroup label="<?= $e($g) ?>"><?php foreach($rows as $r):?><option value="<?= $e($r['key']) ?>" data-url="<?= $reportUrl(['report'=>$r['key']]) ?>" <?= $d['key']===$r['key']?'selected':'' ?>><?= $e($r['name']) ?></option><?php endforeach;?></optgroup><?php endforeach;?></select></label>
   <?php if($d['date']):?><label><?= $e($d['date']) ?> · de<input class="form-control" type="date" name="from" value="<?= $e($filters['from']) ?>" min="2000-01-01" max="2100-12-31" <?= $d['required']?'required':'' ?>></label><label>Até<input class="form-control" type="date" name="to" value="<?= $e($filters['to']) ?>" min="2000-01-01" max="2100-12-31" <?= $d['required']?'required':'' ?>></label><?php endif;?>
   <?php if($d['search']):?><label>Pesquisa<input class="form-control" name="q" maxlength="120" value="<?= $e($filters['q']) ?>" placeholder="Nome, descrição ou código"></label><?php endif;?>
   <?php if($d['client']):?><label>Cliente<select class="form-select" name="client_id"><option value="">Todos os clientes</option><?php foreach($clients as $client):?><option value="<?= $e($client['id']) ?>" <?= (string)$client['id']===$filters['client_id']?'selected':'' ?>><?= $e($client['name'].($client['company']!==''?' · '.$client['company']:'')) ?></option><?php endforeach;?></select></label><?php endif;?>
   <?php if($d['states']):?><label>Situação<select class="form-select" name="status"><option value="">Todas as situações</option><?php foreach($d['states'] as $k=>$v):?><option value="<?= $e($k) ?>" <?= $filters['status']===(string)$k?'selected':'' ?>><?= $e($v) ?></option><?php endforeach;?></select></label><?php endif;?>
   <?php if($d['facets']):?><label><?= $e($d['facet_label']) ?><select class="form-select" name="facet"><option value="">Todos</option><?php foreach($d['facets'] as $k=>$v):?><option value="<?= $e($k) ?>" <?= $filters['facet']===(string)$k?'selected':'' ?>><?= $e($v) ?></option><?php endforeach;?></select></label><?php endif;?>
   <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-1"></i> Gerar relatório</button>
  </form>
  <?php if($d['date']):?><p class="mr-note mt-2 mb-0"><?= $d['required']?'Selecione um intervalo de até 366 dias.':'Deixe ambas as datas em branco para consultar todas. Se preencher, use intervalo de até 366 dias.' ?> Situações e saldos são atuais, não reconstruídos em datas passadas.</p><?php endif;?>
 </section>
 <?php if($result!==null):$params=['report'=>$d['key']]+$filters;$exportUrl=static fn(string $format)=>$url('admin/relatorios/exportar?'.http_build_query($params+['format'=>$format]));?>
  <section class="mr-stats" aria-label="Totais do resultado">
   <div class="pm-card mr-stat"><span>Registros encontrados</span><strong><?= Report::value($result['total'],'number',$d) ?></strong></div>
   <?php foreach($result['metrics'] as $m):?><div class="pm-card mr-stat"><span><?= $e($m['label']) ?></span><strong><?= $e(Report::value($m['value'],$m['type'],$d)) ?></strong></div><?php endforeach;?>
  </section>
  <section class="pm-card mr-result">
   <div class="mr-section-head"><div><h2>Resultado da consulta</h2><p class="mr-note"><?= $e($context) ?><?php if($result['extra']):?><br><?= $e($result['extra']) ?><?php endif;?></p></div><div class="mr-actions">
    <?php foreach(['pdf'=>['PDF',Report::PDF_LIMIT,'fa-file-pdf'],'csv'=>['CSV',Report::CSV_LIMIT,'fa-file-csv']] as $format=>[$label,$limit,$icon]):if($result['total']<=$limit):?><a class="btn <?= $format==='pdf'?'btn-outline-info':'btn-outline-success' ?>" href="<?= $exportUrl($format) ?>"><i class="fa-solid <?= $e($icon) ?> me-1"></i><?= $e($label) ?></a><?php else:?><button type="button" class="btn btn-outline-secondary" disabled title="Reduza os filtros para até <?= (int)$limit ?> registros"><?= $e($label) ?> · limite <?= (int)$limit ?></button><?php endif;endforeach;?>
   </div></div>
   <?php if($result['total']>Report::PDF_LIMIT):?><p class="mr-note">PDF: máximo de <?= Report::PDF_LIMIT ?> registros; CSV: até <?= Report::CSV_LIMIT ?>. Refine os filtros se exceder o limite. Os arquivos incluem todas as linhas filtradas permitidas, não apenas a página atual.</p><?php endif;?>
   <div class="table-responsive mr-table-scroll" tabindex="0" aria-label="Tabela de resultados, role horizontalmente se necessário">
    <table class="table mr-table"><thead><tr><?php foreach($d['columns'] as $col):?><th scope="col" class="<?= in_array($col['type'],['money','number','decimal','percent'],true)?'mr-numeric':'' ?>"><?= $e($col['label']) ?></th><?php endforeach;?></tr></thead>
     <tbody><?php foreach($result['items'] as $row):?><tr><?php foreach($d['columns'] as $col):$value=$row[$col['key']]??null;$label=Report::value($value,$col['type'],$d);?><td class="<?= in_array($col['type'],['money','number','decimal','percent'],true)?'mr-numeric':'' ?> <?= in_array($col['type'],['ref','date','utc','local','state'],true)?'mr-nowrap':'' ?>"><?php if($col['type']==='state'):?><span class="mr-status <?= in_array($value,['overdue','expired','lost','rejected','cancelled'],true)?'mr-danger':(in_array($value,['active','accepted','paid','completed','won','published'],true)?'mr-ok':'') ?>"><?= $e($label) ?></span><?php else:?><?= $e($label) ?><?php endif;?></td><?php endforeach;?></tr><?php endforeach;?>
     <?php if(!$result['items']):?><tr><td colspan="<?= count($d['columns']) ?>" class="text-center pm-muted py-4">Nenhum registro encontrado. Ajuste os filtros ou cadastre informações no módulo correspondente.</td></tr><?php endif;?></tbody>
    </table>
   </div>
   <div class="mr-pagination"><span class="mr-note">Página <?= (int)$result['page'] ?> de <?= (int)$result['pages'] ?> · <?= (int)$result['total'] ?> registro(s)</span><div class="mr-actions"><?php if($result['page']>1):?><a class="btn btn-outline-secondary btn-sm" href="<?= $reportUrl($params+['page'=>1]) ?>">Primeira</a><a class="btn btn-outline-secondary btn-sm" href="<?= $reportUrl($params+['page'=>$result['page']-1]) ?>">Anterior</a><?php endif;?><?php if($result['page']<$result['pages']):?><a class="btn btn-outline-secondary btn-sm" href="<?= $reportUrl($params+['page'=>$result['page']+1]) ?>">Próxima</a><a class="btn btn-outline-secondary btn-sm" href="<?= $reportUrl($params+['page'=>$result['pages']]) ?>">Última</a><?php endif;?></div></div>
  </section>
  <p class="mr-note"><i class="fa-solid fa-circle-info me-1"></i> Totais calculados sobre todos os registros que atendem aos filtros. Dados de uso interno; valores financeiros representam registros do sistema.</p>
 <?php endif;?>
 <?php endif;?>
</div>
<?php $content=ob_get_clean();require dirname(__DIR__).'/admin/layout.php';?>
