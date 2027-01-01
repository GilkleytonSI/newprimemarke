<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use App\Core\Database;
use App\Models\{Article,Project,User};

function readJson(string $file): array {
    if (!is_file($file) || !is_readable($file)) throw new RuntimeException('Arquivo de origem ausente: '.basename($file));
    $data=json_decode((string)file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
    if (!is_array($data)) throw new RuntimeException('JSON inválido: '.basename($file));
    return $data;
}
function records(string $file): array {
    $data=readJson($file);
    if (array_values($data)!==$data) throw new RuntimeException('Lista inválida: '.basename($file));
    foreach ($data as $row) if (!is_array($row)) throw new RuntimeException('Registro inválido: '.basename($file));
    return $data;
}
function validateRecord(array $row,array $strings,array $bools,array $ints): void {
    foreach ($strings as $key=>$max) {
        if (!array_key_exists($key,$row)||!is_string($row[$key])||!mb_check_encoding($row[$key],'UTF-8')||mb_strlen($row[$key])>$max)
            throw new RuntimeException('Campo inválido na origem: '.$key.' ('.($row['id']??'?').').');
    }
    foreach ($bools as $key) if (!isset($row[$key])||!is_bool($row[$key])) throw new RuntimeException('Status inválido: '.$key);
    foreach ($ints as $key=>$max) if (!isset($row[$key])||!is_int($row[$key])||$row[$key]<0||$row[$key]>$max) throw new RuntimeException('Número inválido: '.$key);
    if (!preg_match('/^[a-z0-9-]{1,60}$/D',$row['id'])) throw new RuntimeException('ID inválido na origem.');
}
$db=null;
try {
    $db=Database::raw();
    $sql=(string)file_get_contents(dirname(__DIR__).'/database/schema.sql');
    foreach (explode(';',$sql) as $statement) if(trim($statement)!=='') $db->exec($statement);
    $db->beginTransaction();
    $state=$db->query('SELECT legacy_migrated_at FROM app_state WHERE id=1 FOR UPDATE')->fetchColumn();
    if ($state) {
        $db->commit();
        echo "Migração já concluída. Nenhum dado foi alterado. Execute scripts/upgrade-09.php se estiver instalando o Bloco 09.\n";
        exit(0);
    }
    foreach (['articles','projects','users'] as $table) {
        if ((int)$db->query('SELECT COUNT(*) FROM '.$table)->fetchColumn()>0) {
            throw new RuntimeException('Banco já contém dados sem marca de migração; não será sobrescrito. Use um banco vazio ou restaure o backup completo.');
        }
    }
    $args=getopt('',['email:','name:']);
    $email=User::email(is_string($args['email']??null)?$args['email']:'');
    $name=User::name(is_string($args['name']??null)?$args['name']:'');
    $dir=dirname(__DIR__).'/storage/data/';
    $articles=records($dir.'articles.json');
    $projects=records($dir.'projects.json');
    if (is_file($dir.'admin.json')) {
        $data=readJson($dir.'admin.json');
        $hash=$data['password_hash']??null;
        if (!is_string($hash)||strlen($hash)>255||password_get_info($hash)['algoName']==='unknown') {
            throw new RuntimeException('Hash administrativo inválido. Restaure o admin.json original.');
        }
    } else {
        $password=getenv('PM_ADMIN_PASSWORD');
        $hash=User::hash(is_string($password)?$password:'');
    }
    $articleFields=['id','slug','title','summary','content','category','author','date','image','published','featured','minutes','created_at','updated_at'];
    $stmt=$db->prepare('INSERT INTO articles ('.implode(',',$articleFields).') VALUES ('.implode(',',array_fill(0,count($articleFields),'?')).')');
    $highlights=0;
    foreach ($articles as $row) {
        validateRecord($row,['id'=>60,'slug'=>120,'title'=>180,'summary'=>600,'content'=>40000,'category'=>40,'author'=>100,'date'=>10,'image'=>2048,'created_at'=>35,'updated_at'=>35],['published','featured'],['minutes'=>4294967295]);
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$row['date']);
        if (!$d||$d->format('Y-m-d')!==$row['date']||!isset(Article::CATEGORIES[$row['category']])||!preg_match('/^[a-z0-9-]+$/D',$row['slug'])||($row['featured']&&!$row['published'])) throw new RuntimeException('Artigo com dados inconsistentes: '.$row['id']);
        if ($row['featured'] && ++$highlights>1) throw new RuntimeException('Mais de um destaque na origem. Corrija no JSON antes da migração.');
        $stmt->execute(array_map(static fn($key)=>is_bool($row[$key])?(int)$row[$key]:$row[$key],$articleFields));
    }
    $stmt=$db->prepare('INSERT INTO projects (id,title,description,category,type,image,technologies,link,published,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?)');
    foreach ($projects as $row) {
        validateRecord($row,['id'=>60,'title'=>120,'description'=>2000,'category'=>40,'type'=>100,'image'=>2048,'link'=>2048],['published'],['order'=>99999]);
        if (!isset(Project::CATEGORIES[$row['category']])||!is_array($row['technologies']??null)||array_values($row['technologies'])!==$row['technologies']) throw new RuntimeException('Projeto com dados inconsistentes: '.$row['id']);
        foreach ($row['technologies'] as $tech) if (!is_string($tech)) throw new RuntimeException('Tecnologia inválida: '.$row['id']);
        $stmt->execute([$row['id'],$row['title'],$row['description'],$row['category'],$row['type'],$row['image'],json_encode($row['technologies'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$row['link'],(int)$row['published'],$row['order']]);
    }
    $stmt=$db->prepare("INSERT INTO users (name,email,password_hash,role,active) VALUES (?,?,?,'superadmin',1)");
    $stmt->execute([$name,$email,$hash]);
    $db->exec('UPDATE app_state SET legacy_migrated_at=UTC_TIMESTAMP() WHERE id=1');
    $db->commit();
    echo "Migração concluída: ".count($articles)." artigo(s), ".count($projects)." projeto(s) e 1 superadministrador.\n";
    echo "Login: ".$email."\n";
    echo "Os JSON originais e as imagens não foram modificados.\nAgora execute scripts/upgrade-09.php para instalar categorias e biblioteca de mídia; em seguida execute scripts/upgrade-10.php, scripts/upgrade-11.php, scripts/upgrade-12.php, scripts/upgrade-13.php, scripts/upgrade-14.php, scripts/upgrade-15.php, scripts/upgrade-16.php, scripts/upgrade-17.php scripts/upgrade-17.1.php e scripts/upgrade-18.php.\n";
} catch (Throwable $e) {
    if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
    // SQL errors can disclose connection details; report SQLSTATE only.
    $message=$e instanceof PDOException?'Falha MySQL (SQLSTATE '.$e->getCode().'). Confira banco, credenciais, schema e dados.':$e->getMessage();
    fwrite(STDERR,"Migração não concluída: ".$message."\nNenhum registro da migração foi confirmado; tabelas vazias podem ter sido criadas.\n");
    exit(1);
}
