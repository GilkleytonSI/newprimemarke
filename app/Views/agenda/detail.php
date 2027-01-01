<?php
use App\Models\Agenda;
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$title='Detalhes do compromisso';
$fmt=static fn($v)=>(new DateTimeImmutable($v,Agenda::tz()))->format('d/m/Y \à\s H:i');
ob_start();?>
<section class="pm-ag">
 <div class="pm-ag-head"><div><a href="<?= $esc(base_url('portal/agenda?month='.substr($event['starts_at'],0,7))) ?>">‹ Voltar à minha agenda</a><h1><?= $esc($event['title']) ?></h1><p><?= $esc(Agenda::KINDS[$event['kind']]) ?> · <?= $esc(Agenda::STATUSES[$event['status']]) ?></p></div></div>
 <section class="pm-ag-panel"><h2>Informações do compromisso</h2>
 <dl class="pm-ag-detail"><div><dt>Início</dt><dd><?= $esc($fmt($event['starts_at'])) ?></dd></div><div><dt>Fim</dt><dd><?= $esc($fmt($event['ends_at'])) ?></dd></div><div><dt>Prioridade</dt><dd><?= $esc(Agenda::PRIORITIES[$event['priority']]) ?></dd></div><?php if($event['location']!==''):?><div><dt>Local</dt><dd><?= $esc($event['location']) ?></dd></div><?php endif;?></dl>
 <?php if($event['public_note']!==''):?><p class="pm-ag-text"><?= $esc($event['public_note']) ?></p><?php endif;?>
 <?php if($event['meeting_url']!==''&&in_array($event['status'],['scheduled','confirmed'],true)&&strtolower((string)parse_url($event['meeting_url'],PHP_URL_SCHEME))==='https'):?><a class="pm-ag-btn" href="<?= $esc($event['meeting_url']) ?>" target="_blank" rel="noopener noreferrer">Acessar reunião</a><?php endif;?>
 <p class="pm-ag-note">Horário de Brasília (UTC−3). Caso tenha dúvidas ou precise reagendar, entre em contato com a equipe em Solicitações.</p></section>
</section>
<?php $content=ob_get_clean();require dirname(__DIR__).'/portal/layout.php';?>
