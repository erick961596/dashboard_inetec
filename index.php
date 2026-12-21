<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
start_session();
migrar();
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

foreach (glob(__DIR__ . '/app/controllers/*.php') as $f) require $f;

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = base_path();
if ($base !== '' && str_starts_with($path, $base)) $path = substr($path, strlen($base));
$path = '/' . trim(rawurldecode($path), '/');
if ($path === '/index.php') $path = '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$routes = [
    ['GET',  '/login', 'login_form'],
    ['POST', '/login', 'login_post'],
    ['POST', '/logout', 'logout_post'],
    ['GET',  '/', 'dashboard'],
    ['GET',  '/estudiantes', 'estudiantes_index'],
    ['GET',  '/matricula/nueva', 'matricula_form'],
    ['POST', '/matricula/nueva', 'matricula_store'],
    ['GET',  '/estudiantes/(\d+)', 'estudiante_show'],
    ['GET',  '/estudiantes/(\d+)/editar', 'estudiante_edit'],
    ['POST', '/estudiantes/(\d+)/editar', 'estudiante_update'],
    ['POST', '/estudiantes/(\d+)/gestion', 'gestion_store'],
    ['POST', '/estudiantes/(\d+)/correo-cobro', 'correo_cobro'],
    ['GET',  '/matriculas/(\d+)/editar', 'matricula_edit'],
    ['POST', '/matriculas/(\d+)/editar', 'matricula_update'],
    ['GET',  '/prospectos', 'prospectos_index'],
    ['POST', '/estudiantes/(\d+)/prospecto', 'prospecto_update'],
    ['POST', '/catalogos/admision', 'admision_save'],
    ['GET',  '/cobros', 'cobros_index'],
    ['GET',  '/gestiones', 'gestiones_index'],
    ['GET',  '/pagos', 'pagos_index'],
    ['GET',  '/pagos/nuevo', 'pago_form'],
    ['POST', '/pagos/nuevo', 'pago_store'],
    ['POST', '/pagos/(\d+)/anular', 'pago_anular'],
    ['GET',  '/comprobantes/(\d+)', 'comprobante_ver'],
    ['GET',  '/reportes', 'reportes_index'],
    ['GET',  '/reportes/exportar', 'reportes_exportar'],
    ['GET',  '/auditoria', 'auditoria_index'],
    ['GET',  '/usuarios', 'usuarios_index'],
    ['GET',  '/usuarios/nuevo', 'usuario_form'],
    ['POST', '/usuarios/nuevo', 'usuario_save'],
    ['GET',  '/usuarios/(\d+)', 'usuario_form'],
    ['POST', '/usuarios/(\d+)', 'usuario_save'],
    ['GET',  '/roles', 'roles_index'],
    ['POST', '/roles', 'roles_save'],
    ['GET',  '/catalogos', 'catalogos_index'],
    ['POST', '/catalogos/sede', 'sede_save'],
    ['POST', '/catalogos/curso', 'curso_save'],
    ['GET',  '/configuracion', 'config_form'],
    ['POST', '/configuracion', 'config_save'],
    ['POST', '/configuracion/probar-correo', 'config_test_mail'],
    ['GET',  '/perfil', 'perfil_form'],
    ['POST', '/perfil', 'perfil_save'],
    ['GET',  '/api/cedula', 'api_cedula'],
    ['GET',  '/tarea-diaria', 'tarea_diaria'],
    ['GET',  '/instalar', 'instalar_form'],
    ['POST', '/instalar', 'instalar_post'],
];

try {
    $allowed = false;
    foreach ($routes as [$m, $pattern, $handler]) {
        if (preg_match('#^' . $pattern . '$#', $path, $mt)) {
            $allowed = true;
            if ($m !== $method) continue;
            if ($method === 'POST') csrf_check();
            array_shift($mt);
            $handler(...array_map('intval', $mt));
            exit;
        }
    }
    abort($allowed ? 405 : 404, $allowed ? 'Método no permitido' : 'Página no encontrada');
} catch (Throwable $ex) {
    error_log('[INETEC] ' . $ex);
    if (cfg('debug')) { http_response_code(500); echo '<pre>' . e((string)$ex) . '</pre>'; exit; }
    abort(500, 'Ocurrió un error inesperado. Intente de nuevo o contacte al administrador.');
}
