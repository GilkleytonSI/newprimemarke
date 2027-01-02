<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Core\Database;
try {
    $db=Database::pdo();
    if((int)$db->query("SELECT COUNT(*) FROM schema_migrations WHERE version IN ('09','10','11','12','13','14','15','16','17','17.1','18','19','20','21','22')")->fetchColumn()!==15)throw new RuntimeException('Conclua primeiro as atualizações até o Bloco 22.');
    $sql=file_get_contents(dirname(__DIR__).'/database/upgrade-23.sql');
    if($sql===false)throw new RuntimeException('Arquivo SQL não encontrado.');
    foreach(explode(';',$sql) as $statement)if(trim($statement)!=='')$db->exec($statement);
    if((int)$db->query("SELECT COUNT(*) FROM schema_migrations WHERE version='23'")->fetchColumn()!==1)throw new RuntimeException('Migração 23 não registrada.');
    echo "Bloco 23 instalado. Registros anteriores preservados.\n";
}catch(Throwable $e){
    fwrite(STDERR,'Atualização não concluída: '.($e instanceof PDOException?'SQLSTATE '.$e->getCode().' / MySQL '.($e->errorInfo[1]??'N/A'):$e->getMessage())."\n");exit(1);
}
