<?php
declare(strict_types=1);
namespace App\Core;
final class Permissions {
    public const ROLES = [
        'superadmin'=>'Superadministrador',
        'admin'=>'Administrador',
        'editor'=>'Editor',
    ];
    public static function allows(string $role,string $permission): bool {
        $permissions=[
            'superadmin'=>['content.read','content.edit','content.publish','content.delete','users.manage','profile'],
            'admin'=>['content.read','content.edit','content.publish','content.delete','profile'],
            'editor'=>['content.read','content.edit','profile'],
        ];
        return in_array($permission,$permissions[$role]??[],true);
    }
}
