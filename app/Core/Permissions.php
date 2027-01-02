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
            'superadmin'=>['content.read','content.edit','content.publish','content.delete','users.manage','settings.manage','leads.manage','proposals.manage','commercial.manage','strategy.manage','reports.manage','clients.manage','contracts.manage','work.manage','agenda.manage','services.manage','portal.manage','support.manage','finance.manage','testimonials.manage','leads.delete','profile','categories.manage','media.read','media.upload','media.manage'],
            'admin'=>['content.read','content.edit','content.publish','content.delete','leads.manage','proposals.manage','commercial.manage','strategy.manage','reports.manage','clients.manage','contracts.manage','work.manage','agenda.manage','services.manage','portal.manage','support.manage','finance.manage','testimonials.manage','profile','categories.manage','media.read','media.upload','media.manage'],
            'editor'=>['content.read','content.edit','profile','media.read','media.upload'],
        ];
        return in_array($permission,$permissions[$role]??[],true);
    }
}
