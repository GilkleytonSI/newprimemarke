<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Core\Database;
use App\Models\{SiteSettings,Media};
try {
    $db=Database::pdo();
    $version=$db->query("SELECT version FROM schema_migrations WHERE version='09'")->fetchColumn();
    if(!$version)throw new RuntimeException('Instale primeiro o Bloco 09: php scripts/upgrade-09.php');
    $sql=(string)file_get_contents(dirname(__DIR__).'/database/upgrade-10.sql');
    foreach(explode(';',$sql) as $statement)if(trim($statement)!=='')$db->exec($statement);
    $result=Database::write(static function(PDO $db):array {
        if($db->query("SELECT version FROM schema_migrations WHERE version='10'")->fetchColumn()!==false)return ['already'=>true];
        $insert=$db->prepare('INSERT IGNORE INTO site_settings (setting_key,setting_value) VALUES (?,?)');
        foreach(SiteSettings::defaults() as $key=>$value)$insert->execute([$key,$value]);
        $select=$db->prepare('SELECT setting_value FROM site_settings WHERE setting_key=?');
        foreach(SiteSettings::IMAGE_KEYS as $key){
            $select->execute([$key]);$path=(string)$select->fetchColumn();
            if($path!=='')Media::register($db,$path,$key==='about_image'?'Imagem institucional':$key,'',false);
        }
        $db->exec("INSERT INTO schema_migrations (version) VALUES ('10')");
        return ['already'=>false,'total'=>(int)$db->query('SELECT COUNT(*) FROM site_settings')->fetchColumn()];
    });
    if($result['already'])echo "Bloco 10 já instalado. Nenhuma configuração alterada.\n";
    else echo "Bloco 10 concluído: ".$result['total']." configuração(ões) cadastrada(s).\nArtigos, projetos, usuários e mídias existentes foram preservados.\n";
}catch(Throwable $e){
    $message=$e instanceof PDOException?'Falha MySQL (SQLSTATE '.$e->getCode().'). Confira o banco, as permissões e a atualização anterior.':$e->getMessage();
    fwrite(STDERR,"Atualização não concluída: ".$message."\n");exit(1);
}
