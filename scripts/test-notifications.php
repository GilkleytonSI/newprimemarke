<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Core\Database;
use App\Models\Notification;
try {
    $db=Database::pdo();
    if((int)$db->query("SELECT COUNT(*) FROM schema_migrations WHERE version='19'")->fetchColumn()!==1)throw new RuntimeException('Aplique primeiro o Bloco 19.');
    $admin=$db->query("SELECT id,role FROM users WHERE active=1 AND role='superadmin' ORDER BY id LIMIT 1")->fetch();
    if(!$admin)throw new RuntimeException('Nenhum superadministrador ativo.');
    $a=new Notification(false,$admin);
    $all=$a->all();
    foreach($all as $e){
        if(!str_starts_with($e['path'],'admin/')||!preg_match('/^[a-f0-9]{64}$/D',$e['key']))throw new RuntimeException('Chave ou rota administrativa inválida.');
    }
    if(count(array_unique(array_column($all,'key')))!==count($all))throw new RuntimeException('Chaves repetidas.');
    echo 'Administração: '.count($all).' notificações; '.$a->unread()." não lidas.\n";
    // Check permission projection even when no real editor exists. No records written.
    $editor=new Notification(false,['id'=>$admin['id'],'role'=>'editor']);
    if(isset($editor->modules()['clients'])||isset($editor->modules()['receivables'])||isset($editor->modules()['users']))throw new RuntimeException('Escopo de editor incorreto.');
    foreach($editor->all() as $e)if(!isset($editor->modules()[$e['module']]))throw new RuntimeException('Notificação fora da permissão do editor.');
    echo "Editor: filtros de permissão OK.\n";
    $client=$db->query("SELECT c.id AS client_id FROM clients c JOIN portal_accounts a ON a.client_id=c.id WHERE c.status='active' AND a.enabled=1 AND a.password_hash IS NOT NULL ORDER BY c.id LIMIT 1")->fetch();
    if($client){
        $n=new Notification(true,$client);
        foreach($n->all() as $e)if(!str_starts_with($e['path'],'portal/')||!isset($n->modules()[$e['module']]))throw new RuntimeException('Escopo do portal incorreto.');
        echo 'Portal: '.count($n->all()).' notificações; '.$n->unread()." não lidas.\n";
    }else echo "Portal: não há conta ativa para testar.\n";
    echo "Verificação somente leitura concluída. Faça também os testes de navegação e leitura pelo navegador.\n";
}catch(Throwable $e){
    fwrite(STDERR,'Falha: '.($e instanceof PDOException?'SQLSTATE '.$e->getCode().' / MySQL '.($e->errorInfo[1]??'N/A').' / '.basename($e->getFile()).':'.$e->getLine():$e->getMessage())."\n");exit(1);
}
