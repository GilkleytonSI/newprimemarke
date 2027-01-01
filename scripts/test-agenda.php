<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Core\{Database,Permissions};
use App\Models\Agenda;
try{
    $db=Database::pdo();
    if((int)$db->query("SELECT COUNT(*) FROM schema_migrations WHERE version='20'")->fetchColumn()!==1)throw new RuntimeException('Importe a migração 20.');
    $month=Agenda::month(Agenda::now()->format('Y-m'));
    $filters=['source'=>'','status'=>'','kind'=>'','priority'=>'','owner'=>0];
    foreach([null,0] as $client){
        Agenda::monthItems($month,$client,$filters);
        [$sql,$args]=Agenda::reminderQuery($client,Agenda::now()->format('Y-m-d'));$s=$db->prepare($sql.' LIMIT 1');$s->execute($args);$s->fetchAll();
        if(Agenda::find(0,$client)!==null)throw new RuntimeException('ID inválido retornou registro.');
    }
    foreach(Agenda::RELATIONS as $type=>$unused)Agenda::refs($type,'teste');
    Agenda::users();Agenda::history(0);
    if(Permissions::allows('editor','agenda.manage')||!Permissions::allows('admin','agenda.manage')||!Permissions::allows('superadmin','agenda.manage'))throw new RuntimeException('Permissões incorretas.');
    echo "OK: consultas da agenda, notificações e permissões. Nenhum dado foi alterado.\n";
}catch(Throwable $e){
    fwrite(STDERR,'Verificação falhou: '.($e instanceof PDOException?'SQLSTATE '.$e->getCode().' / MySQL '.($e->errorInfo[1]??'N/A'):$e->getMessage())."\n");exit(1);
}
