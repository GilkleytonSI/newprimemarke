<?php
declare(strict_types=1);
// Ponto de entrada da aplicação: compatível com XAMPP/PHP 8.0.
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode','1');
    session_name('primemarke_session');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) return;
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) require $file;
});
function base_url(string $path = ''): string {
    $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    if (str_ends_with($base, '/public')) $base = substr($base, 0, -7);
    $base = $base === '/' || $base === '.' ? '' : rtrim($base, '/');
    return $base . '/' . ltrim($path, '/');
}
$scriptBase = rtrim(base_url(), '/');
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = substr($uri, strlen($scriptBase));
$path = '/' . trim($path, '/');
if ($path === '/index.php' || $path === '/public/index.php') $path = '/';
$router = new App\Core\Router();
$home = new App\Controllers\HomeController();
$blog = new App\Controllers\BlogController();
$router->get('/', [$home, 'index']);
$router->get('/blog', [$blog, 'index']);
$router->get('/artigo', [$blog, 'show']);
$contact = new App\Controllers\ContactController();
$router->post('/contato/enviar', [$contact, 'send']);
$admin = new App\Controllers\AdminController();
$router->get('/admin/login', [$admin, 'loginForm']);
$router->post('/admin/login', [$admin, 'login']);
$router->post('/admin/logout', [$admin, 'logout']);
$router->get('/admin', [$admin, 'index']);
$router->get('/admin/projetos', [$admin, 'projects']);
$router->get('/admin/artigos', [$admin, 'articles']);
$router->get('/admin/artigo', [$admin, 'articleForm']);
$router->post('/admin/artigo/salvar', [$admin, 'articleSave']);
$router->post('/admin/artigo/status', [$admin, 'articleToggle']);
$router->post('/admin/artigo/excluir', [$admin, 'articleDelete']);
$router->get('/admin/projeto', [$admin, 'form']);
$router->post('/admin/projeto/salvar', [$admin, 'save']);
$router->post('/admin/projeto/status', [$admin, 'toggle']);
$router->post('/admin/projeto/excluir', [$admin, 'delete']);
$router->get('/admin/usuarios', [$admin, 'users']);
$router->get('/admin/usuario', [$admin, 'userForm']);
$router->post('/admin/usuario/salvar', [$admin, 'userSave']);
$router->get('/admin/perfil', [$admin, 'profile']);
$router->post('/admin/perfil/salvar', [$admin, 'profileSave']);
try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
} catch (App\Core\AccessDenied $e) {
    http_response_code(403);
    App\Core\View::render('admin/forbidden',['message'=>$e->getMessage()]);
} catch (PDOException|App\Core\DatabaseUnavailable $e) {
    error_log('PrimeMarke: banco indisponível ('.$e->getCode().').');
    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="pt-BR"><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>PrimeMarke</title><body style="font:16px system-ui;padding:3rem;background:#07101e;color:white"><h1>Serviço temporariamente indisponível</h1><p>O banco não está acessível ou a instalação ainda não foi concluída. Tente novamente mais tarde.</p></body></html>';
}
