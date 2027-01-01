<?php
use App\Models\{Expense,Lead};
require __DIR__.'/helpers.php';$title='Nova despesa';$active='finance';ob_start();?>
<div class="sup fin"><?php require dirname(__DIR__).'/finance/nav.php';?><header class="sup-head"><div><a href="<?= $url('financeiro/despesas') ?>">← Contas a pagar</a><h1>Nova despesa</h1><p>Registre uma conta única ou divida o valor em parcelas mensais.</p></div></header><?php $notices();?>
<form class="sup-card sup-form" method="post" action="<?= $url('financeiro/despesa/criar') ?>">
<input type="hidden" name="_csrf" value="<?= $token ?>"><input type="hidden" name="request_key" value="<?= $e($requestKey) ?>">
<h2>Identificação da despesa</h2>
<label>Descrição<input name="description" maxlength="160" required placeholder="Ex.: Renovação de hospedagem" value="<?= $e($values['description']??'') ?>"></label>
<div class="sup-grid"><label>Fornecedor / beneficiário<input name="supplier" maxlength="160" required placeholder="Ex.: Empresa fornecedora" value="<?= $e($values['supplier']??'') ?>"></label><label>Categoria<select name="category" required><?php $opt([''=>'Selecione']+Expense::CATEGORIES,$values['category']??'');?></select></label></div>
<h2>Valores e vencimentos</h2>
<div class="sup-grid"><label>Valor total (R$)<input name="amount" inputmode="decimal" maxlength="18" placeholder="Ex.: 149,90" required value="<?= $e($values['amount']??'') ?>"></label><label>Data de emissão<input name="issued_date" type="date" max="<?= $e(Lead::today()) ?>" required value="<?= $e($values['issued_date']??Lead::today()) ?>"></label><label>Primeiro vencimento<input name="first_due" type="date" required value="<?= $e($values['first_due']??Lead::today()) ?>"></label><label>Quantidade de parcelas<input name="installments" type="number" min="1" max="120" required value="<?= $e($values['installments']??'1') ?>"></label></div>
<p>O valor total é dividido exatamente em centavos, em parcelas mensais a partir do primeiro vencimento. Para despesa à vista, use 1 parcela.</p>
<label>Observações internas<textarea name="notes" maxlength="2000" rows="3" placeholder="Ex.: referência da nota ou condições negociadas"><?= $e($values['notes']??'') ?></textarea></label>
<label class="sup-check"><input type="checkbox" name="confirm" value="1" required> Confirmo o cadastro da despesa e a geração das parcelas.</label><div class="sup-actions"><button class="sup-btn">Registrar despesa</button><a class="sup-btn secondary" href="<?= $url('financeiro/despesas') ?>">Cancelar</a></div>
</form></div>
<?php $content=ob_get_clean();require $finLayout;?>
