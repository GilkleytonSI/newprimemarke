<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Core\Database;
use App\Models\{Article,Project,Media};

try {
    // Ensure Block 08 was installed before creating the new tables.
    $db=Database::pdo();
    $sql=(string)file_get_contents(dirname(__DIR__).'/database/upgrade-09.sql');
    foreach(explode(';',$sql) as $statement)if(trim($statement)!=='')$db->exec($statement);
    $result=Database::write(static function(PDO $db):array{
        $s=$db->prepare('SELECT version FROM schema_migrations WHERE version=?');$s->execute(['09']);
        if ($s->fetchColumn()!==false) return ['already'=>true];
        foreach(['article'=>Article::CATEGORIES,'project'=>Project::CATEGORIES] as $kind=>$defaults){
            $table=$kind==='article'?'articles':'projects';
            // Preserve every legacy identifier; no update of the original content tables.
            foreach($db->query("SELECT DISTINCT category FROM $table")->fetchAll(PDO::FETCH_COLUMN) as $slug) {
                if (!isset($defaults[$slug])) $defaults[$slug]=$slug;
            }
            $s=$db->prepare('INSERT INTO categories (kind,slug,name,sort_order) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE id=id');
            $order=0;
            foreach($defaults as $slug=>$label){$s->execute([$kind,$slug,$label,$order]);$order+=10;}
        }
        $skipped=0;
        foreach(['articles','projects'] as $table){
            foreach($db->query("SELECT image,title FROM $table WHERE image<>'' ORDER BY id")->fetchAll() as $row){
                try{Media::register($db,$row['image'],$row['title'],'',false);}
                catch(InvalidArgumentException $e){$skipped++;} // retain unsupported legacy paths unchanged
            }
        }
        // Index earlier uploads, including unused files. Do not scan static public page artwork.
        foreach(['blog','portfolio','media'] as $folder){
            $dir=dirname(__DIR__).'/public/assets/img/'.$folder;
            foreach(glob($dir.'/*')?:[] as $file){
                if(!is_file($file)||is_link($file))continue;
                try{Media::register($db,'public/assets/img/'.$folder.'/'.basename($file));}
                catch(InvalidArgumentException $e){continue;}
            }
        }
        $db->exec("INSERT INTO schema_migrations (version) VALUES ('09')");
        return ['already'=>false,'categories'=>(int)$db->query('SELECT COUNT(*) FROM categories')->fetchColumn(),'media'=>(int)$db->query('SELECT COUNT(*) FROM media')->fetchColumn(),'skipped'=>$skipped];
    });
    if($result['already']) echo "Bloco 09 já instalado. Nenhum registro alterado.\n";
    else {
        echo "Bloco 09 concluído: ".$result['categories']." categoria(s), ".$result['media']." mídia(s) indexada(s).\n";
        if($result['skipped'])echo $result['skipped']." referência(s) de imagem incompatível(is) foram mantidas no conteúdo, sem indexação. Confira manualmente.\n";
        echo "Artigos, projetos, usuários, imagens e senhas existentes foram preservados.\n";
    }
}catch(Throwable $e){
    $message=$e instanceof PDOException?'Falha MySQL (SQLSTATE '.$e->getCode().'). Confira o banco, as permissões e o schema.':$e->getMessage();
    fwrite(STDERR,"Atualização não concluída: ".$message."\n");exit(1);
}
