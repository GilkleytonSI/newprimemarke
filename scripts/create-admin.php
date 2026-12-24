<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Core\DatabaseUnavailable;
use App\Models\User;

// The first superadministrator is created by migrate.php.
// This CLI-only recovery utility never prints credentials or hashes.
$args=getopt('',['email:','reset','superadmin','list','help']);
$usage = "Uso exclusivo no terminal:\n"
    ."  php scripts/create-admin.php --list\n"
    ."  php scripts/create-admin.php --superadmin --reset\n"
    ."  php scripts/create-admin.php --email=voce@dominio.com --reset\n"
    ."Defina PM_ADMIN_PASSWORD com a nova senha antes de redefinir (mínimo de 8 caracteres, máximo de 72 bytes).\n"
    ."Para a instalação inicial, use scripts/migrate.php.\n";
if (array_key_exists('help',$args)) { echo $usage;exit(0); }
$list=array_key_exists('list',$args);
$reset=array_key_exists('reset',$args);
$super=array_key_exists('superadmin',$args);
$email=$args['email']??null;
if (($list && ($reset || $super || $email!==null)) ||
    (!$list && (!$reset || ($super===is_string($email))))) {
    fwrite(STDERR,$usage);exit(1);
}
try {
    $users=new User();
    if ($list) {
        $rows=$users->all();
        if (!$rows) {echo "Nenhuma conta cadastrada.\n";exit(0);}
        foreach ($rows as $user) {
            printf("%d | %s | %s | %s\n",$user['id'],$user['email'],$user['role'],$user['active']?'Ativo':'Inativo');
        }
        exit(0);
    }
    if ($super) {
        $rows=array_values(array_filter($users->all(),static fn($u)=>$u['role']==='superadmin' && $u['active']));
        if (count($rows)!==1) {
            throw new InvalidArgumentException('Não há exatamente um Superadministrador ativo. Execute --list e informe o e-mail da conta com --email=... --reset.');
        }
        $email=$rows[0]['email'];
    }
    $password=getenv('PM_ADMIN_PASSWORD');
    if (!is_string($password)||$password==='') {
        throw new InvalidArgumentException('PM_ADMIN_PASSWORD não foi definida. Informe a nova senha no PowerShell antes de executar o comando.');
    }
    $email=User::email($email);
    $users->resetPassword($email,$password);
    echo "Senha redefinida. Sessões anteriores invalidadas.\n";
    echo "E-mail para login: ".$email."\n";
} catch(Throwable $e) {
    if ($e instanceof PDOException) {
        $message='Banco indisponível ou estrutura incompleta (SQLSTATE '.$e->getCode().'). Confira se o MySQL está iniciado, se a conexão está correta e se a migração foi concluída.';
    } elseif ($e instanceof DatabaseUnavailable || $e instanceof InvalidArgumentException) {
        $message=$e->getMessage();
    } else {
        $message='Não foi possível redefinir a senha. Confira a configuração local e as extensões PHP.';
    }
    fwrite(STDERR,$message."\n");exit(1);
}
