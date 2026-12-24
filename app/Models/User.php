<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\{Database,Permissions};
use PDO;

final class User {
    private const PUBLIC_FIELDS='id,name,email,role,active,session_version,created_at,updated_at';
    public static function email(string $email): string {
        $email=strtolower(trim($email));
        if (strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new \InvalidArgumentException('Informe um e-mail válido.');
        return $email;
    }
    public static function name(string $name): string {
        $name=trim($name);
        if ($name==='' || mb_strlen($name)>120) throw new \InvalidArgumentException('Informe um nome de até 120 caracteres.');
        return $name;
    }
    public static function hash(string $password): string {
        // bcrypt-compatible byte limit; do not silently truncate passwords.
        if (!mb_check_encoding($password,'UTF-8') || mb_strlen($password)<8 || strlen($password)>72 || str_contains($password,"\0")) {
            throw new \InvalidArgumentException('Use pelo menos 8 caracteres e no máximo 72 bytes (sem caracteres nulos).');
        }
        return password_hash($password,PASSWORD_DEFAULT);
    }
    private static function hydrate(array $row): array {
        $row['id']=(int)$row['id'];$row['active']=(bool)$row['active'];$row['session_version']=(int)$row['session_version'];
        return $row;
    }
    public function all(): array {
        return array_map([self::class,'hydrate'],Database::pdo()->query('SELECT '.self::PUBLIC_FIELDS.' FROM users ORDER BY active DESC, name, id')->fetchAll());
    }
    public function find(int $id): ?array {
        $s=Database::pdo()->prepare('SELECT '.self::PUBLIC_FIELDS.' FROM users WHERE id=?');$s->execute([$id]);$row=$s->fetch();
        return $row?self::hydrate($row):null;
    }
    public function credentials(string $email): ?array {
        $s=Database::pdo()->prepare('SELECT '.self::PUBLIC_FIELDS.',password_hash FROM users WHERE email=?');$s->execute([$email]);$row=$s->fetch();
        return $row?self::hydrate($row):null;
    }
    public function save(array $input,int $actor): int {
        $id=(int)($input['id']??0);$name=self::name((string)($input['name']??''));$email=self::email((string)($input['email']??''));
        $role=$input['role']??'';$active=!empty($input['active']);$password=(string)($input['password']??'');
        if (!is_string($role)||!isset(Permissions::ROLES[$role])) throw new \InvalidArgumentException('Perfil inválido.');
        if ($id<0 || ($id===0 && $password==='')) throw new \InvalidArgumentException('Defina uma senha para o novo usuário.');
        $hash=$password!==''?self::hash($password):null;
        return Database::write(static function(PDO $db) use ($id,$name,$email,$role,$active,$hash,$actor): int {
            $stmt=$db->prepare('SELECT id,role,active FROM users WHERE id=?');$stmt->execute([$id]);$old=$stmt->fetch();
            if ($id && !$old) throw new \InvalidArgumentException('Usuário não encontrado.');
            if ($id === $actor && $id) throw new \InvalidArgumentException('Use Meu perfil para alterar sua própria conta.');
            $unique=$db->prepare('SELECT id FROM users WHERE email=? AND id<>?');$unique->execute([$email,$id]);
            if ($unique->fetchColumn()!==false) throw new \InvalidArgumentException('Este e-mail já está cadastrado.');
            if ($old && $old['role']==='superadmin' && $old['active'] && ($role!=='superadmin'||!$active)) {
                $count=(int)$db->query("SELECT COUNT(*) FROM users WHERE role='superadmin' AND active=1")->fetchColumn();
                if ($count<=1) throw new \InvalidArgumentException('Mantenha ao menos um superadministrador ativo.');
            }
            if (!$id) {
                $stmt=$db->prepare('INSERT INTO users (name,email,password_hash,role,active) VALUES (?,?,?,?,?)');
                $stmt->execute([$name,$email,$hash,$role,(int)$active]);
                return (int)$db->lastInsertId();
            }
            $stmt=$db->prepare('UPDATE users SET name=?, email=?, role=?, active=?, password_hash=COALESCE(?,password_hash), session_version=session_version+1 WHERE id=?');
            $stmt->execute([$name,$email,$role,(int)$active,$hash,$id]);
            return $id;
        });
    }
    public function changeProfile(int $id,string $name,string $email,string $currentPassword,string $newPassword): void {
        $name=self::name($name);$email=self::email($email);$hash=$newPassword!==''?self::hash($newPassword):null;
        Database::write(static function(PDO $db) use ($id,$name,$email,$currentPassword,$hash): void {
            $stmt=$db->prepare('SELECT password_hash FROM users WHERE id=? AND active=1');$stmt->execute([$id]);$old=$stmt->fetchColumn();
            if (!$old || strlen($currentPassword)>4096 || !password_verify($currentPassword,$old)) throw new \InvalidArgumentException('Senha atual incorreta.');
            $stmt=$db->prepare('SELECT id FROM users WHERE email=? AND id<>?');$stmt->execute([$email,$id]);
            if ($stmt->fetchColumn()!==false) throw new \InvalidArgumentException('Este e-mail já está cadastrado.');
            $stmt=$db->prepare('UPDATE users SET name=?,email=?,password_hash=COALESCE(?,password_hash),session_version=session_version+1 WHERE id=?');
            $stmt->execute([$name,$email,$hash,$id]);
        });
    }
    public function resetPassword(string $email,string $password): void {
        $email=self::email($email);$hash=self::hash($password);
        Database::write(static function(PDO $db) use($email,$hash): void {
            $s=$db->prepare('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE email=?');
            $s->execute([$hash,$email]);
            if (!$s->rowCount()) throw new \InvalidArgumentException('Usuário não encontrado.');
        });
    }
}
