<?php
// ============================================================
//  backend/index.php  —  Entry point / Router
// ============================================================

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/middleware/Auth.php';
require_once __DIR__ . '/helpers/helpers.php';

// ── Parse URI ────────────────────────────────────────────────
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri    = rtrim(preg_replace('#^/api#', '', $uri), '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'];

// Corpo da requisição
$body   = json_decode(file_get_contents('php://input'), true) ?? [];

// ── Rotas ────────────────────────────────────────────────────
$routes = [
    // Auth
    ['POST',   '/auth/register',        'auth/register.php'],
    ['POST',   '/auth/login',           'auth/login.php'],
    ['POST',   '/auth/logout',          'auth/logout.php'],
    ['POST',   '/auth/forgot-password', 'auth/forgot_password.php'],
    ['POST',   '/auth/reset-password',  'auth/reset_password.php'],
    ['GET',    '/auth/me',              'auth/me.php'],

    // Utilizadores (admin)
    ['GET',    '/users',                'users/list.php'],
    ['POST',   '/users',                'users/create.php'],
    ['GET',    '/users/{id}',           'users/show.php'],
    ['PUT',    '/users/{id}',           'users/update.php'],
    ['DELETE', '/users/{id}',           'users/delete.php'],
    ['PUT',    '/users/{id}/toggle',    'users/toggle.php'],
    ['PUT',    '/profile',              'users/profile.php'],

    // Filas
    ['GET',    '/queues',               'queue/list.php'],
    ['POST',   '/queues',               'queue/create.php'],
    ['PUT',    '/queues/{id}/status',   'queue/status.php'],
    ['DELETE', '/queues/{id}',          'queue/delete.php'],

    // Tickets / senhas
    ['POST',   '/queues/{id}/ticket',   'queue/issue_ticket.php'],
    ['POST',   '/queues/{id}/call',     'queue/call_next.php'],
    ['PUT',    '/tickets/{id}/serve',   'queue/serve_ticket.php'],
    ['GET',    '/queues/{id}/display',  'queue/display.php'],

    // Relatórios
    ['GET',    '/reports/daily',        'reports/daily.php'],
    ['GET',    '/reports/export/csv',   'reports/export_csv.php'],
    ['GET',    '/reports/export/pdf',   'reports/export_pdf.php'],

    // Configurações
    ['GET',    '/settings',             'users/settings_get.php'],
    ['PUT',    '/settings',             'users/settings_put.php'],
];

function matchRoute(string $method, string $uri, array $routes): ?array {
    foreach ($routes as [$rMethod, $rPath, $file]) {
        if ($rMethod !== $method) continue;
        $pattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $rPath);
        if (preg_match("#^$pattern$#", $uri, $m)) {
            array_shift($m);
            return [$file, $m];
        }
    }
    return null;
}

$match = matchRoute($method, $uri, $routes);

if (!$match) {
    http_response_code(404);
    echo json_encode(['error' => 'Rota não encontrada.']);
    exit;
}

[$file, $params] = $match;
$fullPath = __DIR__ . '/api/' . $file;

if (!file_exists($fullPath)) {
    http_response_code(501);
    echo json_encode(['error' => 'Endpoint não implementado.']);
    exit;
}

// Passa parâmetros e body para o ficheiro de rota
$GLOBALS['route_params'] = $params;
$GLOBALS['request_body'] = $body;

require $fullPath;
