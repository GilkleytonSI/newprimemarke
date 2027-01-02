<?php
declare(strict_types=1);
// Ponto de entrada da aplicação: compatível com XAMPP/PHP 8.0.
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
// Use a separate, path-scoped customer session; admin and customer logins never share privileges.
$isPortal = $path === '/portal' || str_starts_with($path, '/portal/');
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode','1');
    session_name($isPortal?'primemarke_client_session':'primemarke_session');
    session_set_cookie_params(['lifetime'=>0,'path'=>$isPortal?base_url('portal'):'/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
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
$router->get('/admin/conteudo', [$admin, 'contentOverview']);
$strategy = new App\Controllers\StrategicDashboardController();
$router->get('/admin/dashboard-estrategico',[$strategy,'index']);
$router->get('/admin/dashboard-estrategico/exportar',[$strategy,'export']);
$router->post('/admin/dashboard-estrategico/metas/salvar',[$strategy,'saveGoal']);
$reports = new App\Controllers\ManagementReportController();
$router->get('/admin/relatorios',[$reports,'index']);
$router->get('/admin/relatorios/exportar',[$reports,'export']);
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
$catalog = new App\Controllers\CatalogController();
$router->get('/admin/categorias', [$catalog, 'categories']);
$router->get('/admin/categoria', [$catalog, 'categoryForm']);
$router->post('/admin/categoria/salvar', [$catalog, 'categorySave']);
$router->post('/admin/categoria/excluir', [$catalog, 'categoryDelete']);
$router->get('/admin/midias', [$catalog, 'media']);
$router->get('/admin/midia', [$catalog, 'mediaForm']);
$router->post('/admin/midia/salvar', [$catalog, 'mediaSave']);
$router->post('/admin/midia/excluir', [$catalog, 'mediaDelete']);
$settings = new App\Controllers\SettingsController();
$router->get('/admin/configuracoes', [$settings, 'form']);
$router->post('/admin/configuracoes/salvar', [$settings, 'save']);
$leads = new App\Controllers\LeadController();
$router->get('/admin/leads', [$leads, 'index']);
$router->get('/admin/lead', [$leads, 'detail']);
$router->post('/admin/lead/salvar', [$leads, 'save']);
$router->post('/admin/lead/interacao', [$leads, 'interaction']);
$router->post('/admin/lead/excluir', [$leads, 'delete']);
$catalog = new App\Controllers\CommercialCatalogController();
$router->get('/admin/catalogo-comercial',[$catalog,'index']);
$router->get('/admin/catalogo-comercial/item',[$catalog,'detail']);
$router->post('/admin/catalogo-comercial/item/salvar',[$catalog,'save']);
$router->get('/admin/catalogo-comercial/categorias',[$catalog,'categories']);
$router->get('/admin/catalogo-comercial/categoria',[$catalog,'category']);
$router->post('/admin/catalogo-comercial/categoria/salvar',[$catalog,'saveCategory']);
$router->get('/admin/catalogo-comercial/buscar',[$catalog,'lookup']);
$proposals = new App\Controllers\ProposalController();
$router->get('/admin/propostas', [$proposals, 'index']);
$router->get('/admin/proposta', [$proposals, 'detail']);
$router->get('/admin/proposta/pdf', [$proposals, 'adminPdf']);
$router->post('/admin/proposta/salvar', [$proposals, 'save']);
$router->post('/admin/proposta/disponibilizar', [$proposals, 'release']);
$router->post('/admin/proposta/renovar', [$proposals, 'rotate']);
$router->post('/admin/proposta/cancelar', [$proposals, 'cancel']);
$router->get('/proposta', [$proposals, 'publicDetail']);
$router->get('/proposta/pdf', [$proposals, 'publicPdf']);
$router->post('/proposta/responder', [$proposals, 'respond']);

$clients = new App\Controllers\ClientController();
$router->get('/admin/clientes', [$clients, 'index']);
$router->get('/admin/cliente', [$clients, 'detail']);
$router->post('/admin/cliente/salvar', [$clients, 'save']);
$router->post('/admin/cliente/vincular', [$clients, 'link']);
$router->post('/admin/cliente/status', [$clients, 'status']);
$contracts = new App\Controllers\ContractController();
$router->get('/admin/contratos', [$contracts, 'index']);
$router->get('/admin/contrato', [$contracts, 'detail']);
$router->get('/admin/contrato/pdf', [$contracts, 'pdf']);
$router->post('/admin/contrato/salvar', [$contracts, 'save']);
$router->post('/admin/contrato/status', [$contracts, 'status']);

$work = new App\Controllers\WorkProjectController();
$router->get('/admin/projetos-operacionais', [$work, 'index']);
$router->get('/admin/projeto-operacional', [$work, 'detail']);
$router->post('/admin/projeto-operacional/salvar', [$work, 'save']);
$router->post('/admin/projeto-operacional/acao', [$work, 'action']);
$router->get('/admin/entrega/baixar', [$work, 'download']);

$portalAdmin = new App\Controllers\PortalAdminController();
$router->post('/admin/portal/conta', [$portalAdmin, 'account']);
$router->post('/admin/portal/projeto', [$portalAdmin, 'project']);
$router->post('/admin/portal/entrega', [$portalAdmin, 'share']);
$portal = new App\Controllers\PortalController();
$router->get('/portal', [$portal, 'index']);
$router->get('/portal/login', [$portal, 'loginForm']);
$router->post('/portal/login', [$portal, 'login']);
$router->get('/portal/ativar', [$portal, 'activationForm']);
$router->post('/portal/ativar', [$portal, 'activate']);
$router->post('/portal/sair', [$portal, 'logout']);
$router->get('/portal/projeto', [$portal, 'project']);
$router->post('/portal/entrega/responder', [$portal, 'review']);
$router->get('/portal/entrega/baixar', [$portal, 'download']);
$router->get('/portal/perfil', [$portal, 'profile']);
$router->post('/portal/perfil/senha', [$portal, 'password']);
foreach (['admin'=>false,'portal'=>true] as $prefix=>$isClient) {
    $support = new App\Controllers\SupportController($isClient);
    $router->get('/'.$prefix.'/solicitacoes',[$support,'index']);
    $router->get('/'.$prefix.'/solicitacao',[$support,'detail']);
    $router->get('/'.$prefix.'/solicitacao/nova',[$support,'newForm']);
    $router->post('/'.$prefix.'/solicitacao/criar',[$support,'create']);
    $router->post('/'.$prefix.'/solicitacao/responder',[$support,'reply']);
    $router->get('/'.$prefix.'/solicitacao/anexo',[$support,'download']);
    $router->post('/'.$prefix.'/solicitacao/'.($isClient?'encerrar':'atualizar'),[$support,$isClient?'close':'update']);
}

foreach (['admin'=>false,'portal'=>true] as $prefix=>$isClient) {
    $finance = new App\Controllers\FinanceController($isClient);
    $router->get('/'.$prefix.'/financeiro',[$finance,'index']);
    $router->get('/'.$prefix.'/financeiro/cobranca',[$finance,'detail']);
    $router->get('/'.$prefix.'/financeiro/recibo',[$finance,'receipt']);
    if (!$isClient) {
        $router->get('/admin/financeiro/planos',[$finance,'plans']);
        $router->post('/admin/financeiro/plano/criar',[$finance,'createPlan']);
        $router->post('/admin/financeiro/plano/acao',[$finance,'planAction']);
        $router->post('/admin/financeiro/cobranca/acao',[$finance,'action']);
    }
}

$expense = new App\Controllers\ExpenseController();
$router->get('/admin/financeiro/visao',[$expense,'overview']);
$router->get('/admin/financeiro/despesas',[$expense,'index']);
$router->get('/admin/financeiro/despesa/nova',[$expense,'newForm']);
$router->get('/admin/financeiro/despesa',[$expense,'detail']);
$router->post('/admin/financeiro/despesa/criar',[$expense,'create']);
$router->post('/admin/financeiro/despesa/acao',[$expense,'action']);

$testimonials = new App\Controllers\TestimonialController();
$router->get('/portal/avaliacao',[$testimonials,'portalForm']);
$router->post('/portal/avaliacao/salvar',[$testimonials,'save']);
$router->post('/portal/avaliacao/retirar',[$testimonials,'withdraw']);
$router->get('/admin/avaliacoes',[$testimonials,'admin']);
$router->post('/admin/avaliacao/moderar',[$testimonials,'moderate']);

foreach (['admin'=>false,'portal'=>true] as $prefix=>$isClient) {
    $notices = new App\Controllers\NotificationController($isClient);
    $router->get('/'.$prefix.'/notificacoes',[$notices,'index']);
    $router->get('/'.$prefix.'/notificacoes/contagem',[$notices,'count']);
    $router->post('/'.$prefix.'/notificacoes/acao',[$notices,'action']);
}

foreach (['admin'=>false,'portal'=>true] as $prefix=>$isClient) {
    $agenda = new App\Controllers\AgendaController($isClient);
    $router->get('/'.$prefix.'/agenda',[$agenda,'index']);
    $router->get('/'.$prefix.'/agenda/evento',[$agenda,'detail']);
    if (!$isClient) {
        $router->post('/admin/agenda/salvar',[$agenda,'save']);
        $router->get('/admin/agenda/referencias',[$agenda,'refs']);
    }
}

foreach (['admin'=>false,'portal'=>true] as $prefix=>$isClient) {
    $services = new App\Controllers\RecurringServiceController($isClient);
    $router->get('/'.$prefix.'/servicos',[$services,'index']);
    $router->get('/'.$prefix.'/servico',[$services,'detail']);
    if (!$isClient) {
        $router->get('/admin/servico/novo',[$services,'newForm']);
        $router->post('/admin/servico/salvar',[$services,'save']);
        $router->post('/admin/servico/acao',[$services,'action']);
    }
}

try {
    // Do not serve a partially upgraded CMS while the CLI upgrade is pending.
    $migration=App\Core\Database::pdo()->query("SELECT COUNT(*) FROM schema_migrations WHERE version IN ('09','10','11','12','13','14','15','16','17','17.1','18','19','20','21','22','23','24')")->fetchColumn();
    if ((int)$migration!==17) throw new App\Core\DatabaseUnavailable('Atualização do Bloco 09/10/11/12/13/14/15/16/17/17.1/18/19/20/21/22/23/24 pendente.');
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
} catch (App\Core\AccessDenied $e) {
    http_response_code(403);
    App\Core\View::render('admin/forbidden',['message'=>$e->getMessage()]);
} catch (PDOException|App\Core\DatabaseUnavailable $e) {
    error_log('PrimeMarke | SQLSTATE: '.$e->getCode().' | MySQL: '.($e instanceof PDOException?($e->errorInfo[1]??'N/A'):'N/A').' | Arquivo: '.basename($e->getFile()).' | Linha: '.$e->getLine());
    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="pt-BR"><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>PrimeMarke</title><body style="font:16px system-ui;padding:3rem;background:#07101e;color:white"><h1>Serviço temporariamente indisponível</h1><p>O banco não está acessível ou a instalação ainda não foi concluída. Tente novamente mais tarde.</p></body></html>';
}
