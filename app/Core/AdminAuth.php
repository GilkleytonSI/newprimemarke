<?php
declare(strict_types=1);
namespace App\Core;
use App\Models\User;

final class AdminAuth {
    private static ?array $current=null;
    private static bool $loaded=false;
    public static function user(bool $fresh=false): ?array {
        if (self::$loaded && !$fresh) return self::$current;
        self::$loaded=true;self::$current=null;
        $id=$_SESSION['pm_user_id']??null;
        if (!is_int($id) || $id<1) { unset($_SESSION['pm_admin']);return null; }
        $row=(new User())->find($id);
        if (!$row || !$row['active'] || $row['session_version']!==($_SESSION['pm_user_version']??null)) {
            unset($_SESSION['pm_user_id'],$_SESSION['pm_user_version'],$_SESSION['pm_admin']);
            return null;
        }
        return self::$current=$row;
    }
    public static function logged(): bool {return self::user()!==null;}
    public static function requireLogin(): void {
        if (!self::logged()) {header('Location: '.base_url('admin/login'));exit;}
    }
    public static function can(string $permission): bool {
        return Permissions::allows(self::user()['role']??'',$permission);
    }
    public static function requirePermission(string $permission): void {
        self::requireLogin();
        if (!self::can($permission)) throw new AccessDenied('Você não tem permissão para realizar esta ação.');
    }
    public static function login(string $email,string $password): bool {
        $email=strtolower(trim($email));
        if (strlen($email)>254 || strlen($password)>4096 || !filter_var($email,FILTER_VALIDATE_EMAIL)) return false;
        $row=(new User())->credentials($email);
        // Equalize the expensive part for an unknown account, without revealing its existence.
        $hash=$row['password_hash']??'$2y$10$PQG6Q8qggmPTl3RTSaHRUeImNE.OIn2Bq5Vg5cQ70Ma/Zs/rkOuBe';
        $valid=password_verify($password,$hash);
        if (!$row || !$row['active'] || !$valid) return false;
        session_regenerate_id(true);
        unset($_SESSION['pm_admin'],$_SESSION['csrf_token'],$_SESSION['proposal_share'],$_SESSION['portal_invite_once']);
        $_SESSION['pm_user_id']=$row['id'];$_SESSION['pm_user_version']=$row['session_version'];
        self::$loaded=false;self::$current=null;
        return true;
    }
    public static function logout(): void {
        unset($_SESSION['pm_admin'],$_SESSION['pm_user_id'],$_SESSION['pm_user_version'],$_SESSION['csrf_token'],$_SESSION['pm_flash'],$_SESSION['proposal_share'],$_SESSION['portal_invite_once']);
        self::$current=null;self::$loaded=true;
        session_regenerate_id(true);
    }
}
