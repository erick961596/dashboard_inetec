<?php
declare(strict_types=1);

function tarea_diaria(): void { require APP_ROOT . '/cron/recordatorios.php'; }

function instalado(): bool {
    try { return (int)val('SELECT COUNT(*) FROM usuarios') > 0; } catch (PDOException $e) { return false; }
}

function instalar_form(): void {
    if (instalado()) redirect('login');
    view('instalar', ['title' => 'Instalación'], '');
}

function instalar_post(): void {
    if (instalado()) redirect('login');
    $nombre = trim((string)input('nombre')); $usuario = strtolower(trim((string)input('usuario'))); $pass = (string)($_POST['password'] ?? '');
    if ($nombre === '' || !preg_match('/^[a-z0-9._-]{3,60}$/', $usuario) || mb_strlen($pass) < 8) {
        flash('error', 'Complete nombre, usuario (3+ letras/números) y contraseña de al menos 8 caracteres.'); redirect('instalar');
    }
    $tablas = (int)val("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'usuarios'");
    if (!$tablas) {
        $sql = file_get_contents(APP_ROOT . '/install/schema.sql');
        $sql = preg_replace('/^--.*$/m', '', $sql);
        foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) db()->exec($stmt);
    }
    q('INSERT INTO usuarios (nombre, usuario, email, password_hash, rol_id) VALUES (?,?,?,?,1)', [$nombre, $usuario, (string)input('email') ?: null, password_hash($pass, PASSWORD_DEFAULT)]);
    $id = (int)db()->lastInsertId();
    q("INSERT INTO auditoria (usuario_id, usuario_nombre, accion, entidad, entidad_id, descripcion, ip) VALUES (?,?,?,?,?,?,?)", [$id, $nombre, 'instalar', 'sistema', $id, 'Instaló el sistema y creó el usuario administrador', client_ip()]);
    flash('ok', 'Sistema instalado. Ingrese con su usuario.');
    redirect('login');
}
