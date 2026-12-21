<?php
declare(strict_types=1);

function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('INETECSID');
    session_set_cookie_params(['lifetime' => 0, 'path' => base_path() ?: '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    // Expira tras 8 horas de inactividad
    if (isset($_SESSION['last']) && time() - $_SESSION['last'] > 8 * 3600) { $_SESSION = []; session_regenerate_id(true); }
    $_SESSION['last'] = time();
}

function current_user(): ?array {
    static $user = false;
    if (PHP_SAPI === 'cli' || empty($_SESSION['uid'])) return null;
    if ($user === false) {
        $user = row('SELECT u.*, r.nombre AS rol_nombre, s.nombre AS sede_nombre FROM usuarios u JOIN roles r ON r.id = u.rol_id LEFT JOIN sedes s ON s.id = u.sede_id WHERE u.id = ? AND u.activo = 1', [$_SESSION['uid']]);
        if ($user) {
            $user['permisos'] = array_column(rows('SELECT p.clave FROM rol_permisos rp JOIN permisos p ON p.id = rp.permiso_id WHERE rp.rol_id = ?', [$user['rol_id']]), 'clave');
        } else {
            $user = null; unset($_SESSION['uid']);
        }
    }
    return $user;
}

function can(string $perm): bool {
    $u = current_user();
    return $u && in_array($perm, $u['permisos'], true);
}
function can_any(string ...$perms): bool { foreach ($perms as $p) if (can($p)) return true; return false; }

function require_login(): array {
    $u = current_user();
    if (!$u) {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('login');
    }
    return $u;
}
function require_perm(string ...$perms): array {
    $u = require_login();
    foreach ($perms as $p) if (can($p)) return $u;
    abort(403, 'Su usuario no tiene permiso para esta sección.');
}

/** Filtro por sede: los usuarios asignados a una sede solo ven esa sede. */
function sede_scope(string $col): array {
    $u = current_user();
    if ($u && $u['sede_id']) return [" AND $col = ?", [(int)$u['sede_id']]];
    return ['', []];
}

function attempt_login(string $usuario, string $password): ?string {
    $ip = client_ip();
    $fails = (int)val("SELECT COUNT(*) FROM auditoria WHERE accion = 'login_fallido' AND ip = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)", [$ip]);
    if ($fails >= 8) return 'Demasiados intentos fallidos. Espere 15 minutos.';
    $u = row('SELECT * FROM usuarios WHERE usuario = ?', [$usuario]);
    if (!$u || !$u['activo'] || !password_verify($password, $u['password_hash'])) {
        q('INSERT INTO auditoria (usuario_id, usuario_nombre, accion, entidad, entidad_id, descripcion, ip) VALUES (?,?,?,?,?,?,?)',
          [$u['id'] ?? null, $usuario, 'login_fallido', 'usuario', $u['id'] ?? null, 'Intento de ingreso fallido para "' . mb_substr($usuario, 0, 60) . '"', $ip]);
        return 'Usuario o contraseña incorrectos.';
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE usuarios SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    }
    q('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?', [$u['id']]);
    audit('login', 'usuario', (int)$u['id'], 'Ingresó al sistema');
    return null;
}
