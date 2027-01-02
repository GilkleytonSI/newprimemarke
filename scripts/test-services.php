<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Core\{Database,Permissions};
use App\Models\{RecurringService as S,Agenda,Finance};
try{
    $db=Database::pdo();
    if((int)$db->query("SELECT COUNT(*) FROM schema_migrations WHERE version='21'")->fetchColumn()!==1)throw new RuntimeException('Importe a migração 21.');
    $kind=$db->query("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finance_plans' AND COLUMN_NAME='kind'")->fetchColumn();
    if(!is_string($kind)||!str_contains($kind,"'service'")||!str_contains($kind,"'fixed'")||!str_contains($kind,"'monthly'"))throw new RuntimeException('Modalidades financeiras incompletas.');
    $f=['q'=>'','kind'=>'','status'=>'','client_id'=>0,'contract_id'=>0,'owner_id'=>0];S::stats();S::users();S::contracts(0);S::history(0,1);S::expenseOrigin(0);
    foreach([null,0] as $client){
        S::listing($client,$f,1);S::chargeOrigin(0,$client);S::renewals(0,$client,1);
        if(S::find(0,$client)!==null)throw new RuntimeException('ID inválido retornou registro.');
        [$sql,$args]=S::reminderQuery($client,S::horizon());$st=$db->prepare($sql.' LIMIT 1');$st->execute($args);$st->fetchAll();
        Agenda::monthItems(Agenda::month(Agenda::now()->format('Y-m')),$client,['source'=>'service','status'=>'','kind'=>'','priority'=>'','owner'=>0]);
    }
    foreach([['2027-01-31',1,31,'2027-02-28'],['2027-02-28',1,31,'2027-03-31'],['2028-01-31',1,31,'2028-02-29'],['2028-02-29',12,29,'2029-02-28'],['2027-11-30',3,30,'2028-02-29']] as [$due,$cycle,$day,$expected]){
        if(S::nextDate($due,$cycle,$day)!==$expected)throw new RuntimeException('Periodicidade incorreta.');
    }
    if(S::cents(['v'=>'120,50'],'v')!==12050||S::cents(['v'=>'0'],'v')!==0||!isset(Finance::KINDS['service']))throw new RuntimeException('Valores ou modalidade incorretos.');
    if(Permissions::allows('editor','services.manage')||!Permissions::allows('admin','services.manage')||!Permissions::allows('superadmin','services.manage'))throw new RuntimeException('Permissões incorretas.');
    echo "OK: consultas, periodicidade, valores, agenda, notificações e permissões. Nenhum dado foi alterado.\n";
}catch(Throwable $e){fwrite(STDERR,'Verificação falhou: '.($e instanceof PDOException?'SQLSTATE '.$e->getCode().' / MySQL '.($e->errorInfo[1]??'N/A'):$e->getMessage())."\n");exit(1);}
