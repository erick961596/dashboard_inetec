<?php
declare(strict_types=1);

function cfg(string $k, $default = null) { return $GLOBALS['CFG'][$k] ?? $default; }

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . cfg('db_host') . ';dbname=' . cfg('db_name') . ';charset=utf8mb4';
        $pdo = new PDO($dsn, cfg('db_user'), cfg('db_pass'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $off = (new DateTime())->format('P');
        $pdo->exec("SET time_zone = '$off'");
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r === false ? null : $r; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { $v = q($sql, $p)->fetchColumn(); return $v === false ? null : $v; }

function setting(string $k, $default = '') {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (rows('SELECT clave, valor FROM configuracion') as $r) $cache[$r['clave']] = $r['valor'];
    }
    return $cache[$k] ?? $default;
}

function e($s): string { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8'); }

function base_path(): string {
    static $b = null;
    if ($b === null) {
        $b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    }
    return $b;
}
function url(string $path = '', array $qs = []): string {
    $u = base_path() . '/' . ltrim($path, '/');
    if ($qs) $u .= '?' . http_build_query($qs);
    return $u;
}
function asset(string $p): string {
    $f = APP_ROOT . '/assets/' . $p;
    return url('assets/' . $p) . (is_file($f) ? '?v=' . filemtime($f) : '');
}
function redirect(string $path, array $qs = []): never { header('Location: ' . url($path, $qs)); exit; }
function back(string $fallback = ''): never {
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if ($ref && parse_url($ref, PHP_URL_HOST) === ($_SERVER['HTTP_HOST'] ?? '')) { header('Location: ' . $ref); exit; }
    redirect($fallback);
}

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function old(string $k, $default = '') { return $_SESSION['old'][$k] ?? $default; }
function keep_old(): void { $_SESSION['old'] = $_POST; }
function clear_old(): void { unset($_SESSION['old']); }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        exit('La sesión expiró o el formulario no es válido. Regrese e intente de nuevo.');
    }
}

function view(string $name, array $data = [], string $layout = 'layout'): void {
    extract($data, EXTR_SKIP);
    ob_start();
    require APP_ROOT . '/app/views/' . $name . '.php';
    $content = ob_get_clean();
    if ($layout) require APP_ROOT . '/app/views/' . $layout . '.php';
    else echo $content;
}

function abort(int $code, string $msg = ''): never {
    http_response_code($code);
    $title = $code === 403 ? 'Sin permiso' : ($code === 404 ? 'No encontrado' : 'Error');
    view('error', ['code' => $code, 'msg' => $msg ?: $title, 'title' => $title], current_user() ? 'layout' : '');
    exit;
}

function input(string $k, $default = '') {
    $v = $_POST[$k] ?? $_GET[$k] ?? $default;
    return is_string($v) ? trim($v) : $v;
}
function money_in($v): float {
    $v = str_replace([' ', ',', '₡', '$'], ['', '', '', ''], (string)$v);
    return round((float)$v, 2);
}
function money($n): string { return setting('moneda', '₡') . number_format((float)$n, 2, '.', ','); }
function fdate(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : ''; }
function fdatetime(?string $d): string { return $d ? date('d/m/Y h:i a', strtotime($d)) : ''; }
function valid_date(?string $d): bool {
    if (!$d) return false;
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}
function client_ip(): string { return substr($_SERVER['REMOTE_ADDR'] ?? 'cli', 0, 45); }

/**
 * Registra una acción en la bitácora de auditoría.
 * $antes / $despues: arrays; solo se guardan los campos que cambiaron.
 */
function audit(string $accion, string $entidad, ?int $id, string $descripcion, ?array $antes = null, ?array $despues = null): void {
    $cambios = null;
    if ($antes !== null || $despues !== null) {
        $diff = [];
        $keys = array_unique(array_merge(array_keys($antes ?? []), array_keys($despues ?? [])));
        foreach ($keys as $k) {
            if (in_array($k, ['password_hash', 'updated_at', 'smtp_clave'], true)) continue;
            $a = $antes[$k] ?? null; $d = $despues[$k] ?? null;
            if ($antes !== null && $despues !== null && (string)$a === (string)$d) continue;
            $diff[$k] = $antes === null ? $d : ($despues === null ? $a : ['antes' => $a, 'despues' => $d]);
        }
        $cambios = $diff ? json_encode($diff, JSON_UNESCAPED_UNICODE) : null;
    }
    $u = current_user();
    q('INSERT INTO auditoria (usuario_id, usuario_nombre, accion, entidad, entidad_id, descripcion, cambios, ip) VALUES (?,?,?,?,?,?,?,?)',
      [$u['id'] ?? null, $u['nombre'] ?? 'Sistema', $accion, $entidad, $id, mb_substr($descripcion, 0, 500), $cambios, client_ip()]);
}

function provincias(): array {
    return ['San José','Alajuela','Cartago','Heredia','Guanacaste','Puntarenas','Limón'];
}
function metodos_pago(): array { return ['SINPE Móvil','Transferencia','Depósito','Efectivo','Tarjeta']; }
function canales_gestion(): array { return ['Llamada','WhatsApp','Correo','Presencial','Mensaje de texto','Nota interna']; }
function resultados_gestion(): array {
    return ['Contactado','No contesta','Espera respuesta','Promesa de pago','Pagó','Número equivocado','Solicita información','Otro'];
}

/** Paginación sencilla */
function paginate(int $total, int $per = 25): array {
    $page = max(1, (int)($_GET['p'] ?? 1));
    $pages = max(1, (int)ceil($total / $per));
    $page = min($page, $pages);
    return ['page' => $page, 'pages' => $pages, 'per' => $per, 'offset' => ($page - 1) * $per, 'total' => $total];
}
function page_url(int $p): string { $qs = $_GET; $qs['p'] = $p; unset($qs['_route']); return '?' . http_build_query($qs); }
