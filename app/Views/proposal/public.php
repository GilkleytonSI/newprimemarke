<?php
use App\Models\Proposal;
use App\Core\Csrf;
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$stage=$proposal['effective'];$ref=Proposal::ref((int)$proposal['id']);
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow,noarchive"><title><?= $esc($ref) ?> | Proposta comercial</title><link rel="stylesheet" href="<?= $esc(base_url('public/assets/css/proposal-public.css')) ?>"></head><body>
<main class="quote-container">
<header class="quote-header"><div><div class="quote-brand"><?= $esc($proposal['snapshot']['issuer']['name']) ?></div><div class="quote-meta">PROPOSTA COMERCIAL · <?= $esc($ref) ?></div></div><span class="quote-status pm-proposal-<?= $esc($stage) ?>"><?= $esc(Proposal::STATUSES[$stage]) ?></span></header>
<section class="quote-card"><div class="quote-heading"><h1><?= $esc($proposal['title']) ?></h1><a class="quote-button quote-secondary" href="<?= $esc(base_url('proposta/pdf?token='.$token)) ?>">Baixar PDF</a></div>
<?php require __DIR__.'/document.php';?>
</section>
<?php if($error!==''):?><p class="quote-error" role="alert"><?= $esc($error) ?></p><?php endif;?>
<?php if($stage==='sent'):?><section class="quote-card quote-decision"><h2>Sua resposta</h2><p>Revise os serviços, valores e condições acima antes de responder. A decisão será registrada no atendimento.</p>
<form action="<?= $esc(base_url('proposta/responder')) ?>" method="post"><input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>"><input type="hidden" name="token" value="<?= $esc($token) ?>">
<label for="response-name">Seu nome completo *</label><input id="response-name" name="response_name" maxlength="120" minlength="2" required autocomplete="name">
<label for="response-note">Comentário (opcional)</label><textarea id="response-note" name="response_note" maxlength="1800" rows="3"></textarea>
<label class="quote-confirm"><input type="checkbox" name="confirm" value="1" required> Confirmo que li a proposta e desejo registrar a decisão selecionada abaixo.</label>
<div class="quote-actions"><button type="submit" name="decision" value="accepted" class="quote-button quote-accept">Aceitar proposta</button><button type="submit" name="decision" value="rejected" class="quote-button quote-reject">Recusar proposta</button></div>
</form></section>
<?php else:?><section class="quote-card"><h2><?= $stage==='accepted'?'Proposta aceita':($stage==='rejected'?'Proposta recusada':($stage==='expired'?'Validade encerrada':'Proposta cancelada')) ?></h2><p><?= in_array($stage,['accepted','rejected'],true)?'Sua resposta foi registrada. Não é possível alterá-la por este link.':'Esta proposta não aceita novas respostas. Solicite um novo orçamento ao atendimento.' ?></p></section><?php endif;?>
<footer>Este endereço é privado. Compartilhe apenas com as pessoas responsáveis pelo orçamento.</footer>
</main></body></html>
