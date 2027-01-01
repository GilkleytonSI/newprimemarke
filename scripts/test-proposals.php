<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Models\{Proposal,Lead};
use App\Core\ProposalPdf;

// Smoke test sem banco e sem gravar documentos no projeto.
function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
try {
    $input=['title'=>'Proposta de demonstração','valid_until'=>Lead::today(),'delivery'=>'10 dias úteis',
        'payment_terms'=>'50% na aprovação e 50% na entrega.','terms'=>'Exemplo de homologação.',
        'discount_type'=>'percent','discount_value'=>'10,50','items'=>[
            ['title'=>'Criação de site','description'=>'Site institucional responsivo','quantity'=>'2','unit'=>'1250,50'],
            ['title'=>'Configuração','description'=>'Ajustes de exemplo','quantity'=>'1','unit'=>'499,99'],
        ]];
    $v=Proposal::validate($input);
    check($v['data']['subtotal_cents']===300099 && $v['data']['discount_cents']===31510 && $v['data']['total_cents']===268589,'Erro no cálculo do orçamento.');
    foreach ([['discount_value'=>'101'], ['valid_until'=>'2000-01-01'], ['items'=>[]]] as $bad) {
        try { Proposal::validate(array_replace($input,$bad)); } catch (InvalidArgumentException $e) { continue; }
        throw new RuntimeException('Entrada inválida aceita.');
    }
    $p=$v['data']+['id'=>1,'status'=>'draft','effective'=>'draft','created_at'=>gmdate('Y-m-d H:i:s'),'sent_at'=>null,'responded_at'=>null,
        'snapshot'=>['client'=>['name'=>'Cliente de exemplo','company'=>'Empresa de exemplo','email'=>'','phone'=>''],
        'issuer'=>['name'=>'PrimeMarke','email'=>'','phone'=>'','site'=>'']],'items'=>$v['items']];
    check(str_starts_with(ProposalPdf::render($p),'%PDF-'),'PDF inválido.');
    echo "OK: cálculos em centavos, validação e geração de PDF. Nenhum registro alterado.\n";
} catch (Throwable $exception) { fwrite(STDERR,'Falha: '.$exception->getMessage().PHP_EOL); exit(1); }
