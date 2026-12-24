<?php
declare(strict_types=1);
namespace App\Core;
final class View {
    public static function render(string $name, array $data = []): void {
        $base = dirname(__DIR__) . '/Views/';
        $file = $base . $name . '.php';
        if (!is_file($file) || !str_starts_with(realpath($file) ?: '', realpath($base) ?: '')) { throw new \RuntimeException('View inválida'); }
        extract($data, EXTR_SKIP);
        // Only public views may request automatic translation. Do not translate
        // admin data or use any text supplied by a visitor.
        if (in_array($name, ['home/index', 'blog/index', 'blog/show', 'errors/404'], true)
            && Translation::requested()) {
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store');
            if (!Translation::enabled()) {
                echo '{"translations":{}}';
                return;
            }
            ob_start();
            try {
                require $file;
                $html = (string) ob_get_clean();
            } catch (\Throwable $exception) {
                ob_end_clean();
                throw $exception;
            }
            if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
            try {
                $translated = Translation::forPage($html);
            } catch (\Throwable $exception) {
                error_log('PrimeMarke: tradução automática indisponível.');
                $translated = [];
            }
            echo json_encode(['translations' => (object) $translated], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            return;
        }
        require $file;
    }
}
