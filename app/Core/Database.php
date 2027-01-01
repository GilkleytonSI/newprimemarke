<?php
declare(strict_types=1);
namespace App\Core;

use PDO;

final class Database {
    private static ?PDO $pdo = null;
    private static bool $ready = false;

    /** Raw connection: used by the CLI installer before the schema exists. */
    public static function raw(): PDO {
        if (self::$pdo !== null) return self::$pdo;
        if (!class_exists(PDO::class)||!in_array('mysql',PDO::getAvailableDrivers(),true)) throw new DatabaseUnavailable('Extensão pdo_mysql indisponível.');
        $c = require dirname(__DIR__,2).'/config/database.php';
        if (!is_string($c['host']) || !preg_match('/^[a-zA-Z0-9.:-]+$/D',$c['host'])
            || !preg_match('/^[a-zA-Z0-9_\-]+$/D',(string)$c['database'])
            || !preg_match('/^[0-9]+$/D',(string)$c['port']) || (int)$c['port'] < 1 || (int)$c['port'] > 65535) {
            throw new DatabaseUnavailable('Configuração de banco inválida.');
        }
        self::$pdo = new PDO(
            'mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$c['database'].';charset=utf8mb4',
            (string)$c['username'], (string)$c['password'], [
                PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES=>false,
                PDO::ATTR_TIMEOUT=>5,
            ]
        );
        // Keep the connection aligned with the original MySQL schema on XAMPP and hosting.
        self::$pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        // Strict writes prevent silent truncation of legacy values.
        self::$pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
        self::$pdo->exec("SET time_zone = '+00:00'");
        return self::$pdo;
    }
    public static function pdo(): PDO {
        $db=self::raw();
        if (!self::$ready) {
            $state=$db->query('SELECT legacy_migrated_at FROM app_state WHERE id=1')->fetchColumn();
            if (!$state) throw new DatabaseUnavailable('Migração inicial pendente.');
            self::$ready=true;
        }
        return $db;
    }
    /** Serialize CMS writes (low-volume admin) to protect the single highlight and last superadmin. */
    public static function write(callable $action) {
        $db=self::pdo();
        $db->beginTransaction();
        try {
            $db->query('SELECT id FROM app_state WHERE id=1 FOR UPDATE')->fetchColumn();
            if (isset($_SESSION['pm_user_id']) && !AdminAuth::user(true)) throw new AccessDenied('Sua sessão foi encerrada. Entre novamente.');
            $result=$action($db);
            $db->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }
}
