<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Core\Database;
try {
    $db=Database::pdo();
    if ((int)$db->query("SELECT COUNT(*) FROM schema_migrations WHERE version IN ('09','10')")->fetchColumn()!==2)
        throw new RuntimeException('Conclua primeiro os upgrades 09 e 10.');
    $sql=file_get_contents(dirname(__DIR__).'/database/upgrade-11.sql');
    if($sql===false)throw new RuntimeException('Arquivo SQL não encontrado.');
    foreach(explode(';',$sql) as $statement)if(trim($statement)!=='')$db->exec($statement);
    $already=Database::write(static function(PDO $db):bool {
        if ($db->query("SELECT version FROM schema_migrations WHERE version='11'")->fetchColumn()!==false)return true;
        $db->exec("INSERT INTO schema_migrations (version) VALUES ('11')");
        return false;
    });
    echo $already?"Bloco 11 já instalado. Nenhum dado alterado.\n":"Bloco 11 concluído. Central de Leads instalada. Os registros anteriores foram preservados.\n";
}catch(Throwable $e){
    $message=$e instanceof PDOException?'Falha MySQL (SQLSTATE '.$e->getCode().'). Confira a conexão, permissões e atualização anterior.':$e->getMessage();
    fwrite(STDERR,"Atualização não concluída: ".$message."\n");exit(1);
}
