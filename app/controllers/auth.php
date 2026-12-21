<?php
declare(strict_types=1);

function login_form(): void {
    if (current_user()) redirect('');
    view('login', ['title' => 'Ingresar'], '');
}

function login_post(): void {
    $err = attempt_login((string)input('usuario'), (string)($_POST['password'] ?? ''));
    if ($err) { flash('error', $err); redirect('login'); }
    $to = $_SESSION['intended'] ?? '';
    unset($_SESSION['intended']);
    if ($to && str_starts_with($to, base_path() . '/') && !str_contains($to, '//')) { header('Location: ' . $to); exit; }
    redirect('');
}

function logout_post(): void {
    if (current_user()) audit('logout', 'usuario', (int)current_user()['id'], 'Salió del sistema');
    $_SESSION = [];
    session_destroy();
    redirect('login');
}

function perfil_form(): void {
    $u = require_login();
    view('perfil', ['title' => 'Mi perfil', 'u' => $u]);
}

function perfil_save(): void {
    $u = require_login();
    $actual = (string)($_POST['actual'] ?? '');
    $nueva = (string)($_POST['nueva'] ?? '');
    if (!password_verify($actual, $u['password_hash'])) { flash('error', 'La contraseña actual no es correcta.'); redirect('perfil'); }
    if (mb_strlen($nueva) < 8 || $nueva !== ($_POST['confirmar'] ?? '')) { flash('error', 'La nueva contraseña debe tener al menos 8 caracteres y coincidir con la confirmación.'); redirect('perfil'); }
    q('UPDATE usuarios SET password_hash = ? WHERE id = ?', [password_hash($nueva, PASSWORD_DEFAULT), $u['id']]);
    audit('cambiar_clave', 'usuario', (int)$u['id'], 'Cambió su contraseña');
    flash('ok', 'Contraseña actualizada.');
    redirect('perfil');
}

function dashboard(): void {
    $u = require_login();
    if (!can('dashboard.ver')) {
        if (can('cobros.ver')) redirect('cobros');
        if (can('estudiantes.ver')) redirect('estudiantes');
        if (can('prospectos.ver')) redirect('prospectos');
        abort(403, 'Su usuario no tiene secciones asignadas.');
    }
    $sede = (int)input('sede');
    [$sw, $sp] = sede_scope('m.sede_id');
    if ($sede) { $sw .= ' AND m.sede_id = ?'; $sp[] = $sede; }
    [$mor, $tot] = morosidad(['sede' => $sede]);
    $hoy = date('Y-m-d');
    $mesIni = date('Y-m-01');
    $data = [
        'title' => 'Panel general',
        'sede' => $sede,
        'sedes' => rows('SELECT * FROM sedes WHERE activo = 1 ORDER BY nombre'),
        'tot' => $tot,
        'top' => array_slice($mor, 0, 10),
        'rifa' => (int)val("SELECT COUNT(*) FROM matriculas m WHERE m.estado = 'activa' AND m.rifa = 1 $sw", $sp),
        'activos' => (int)val("SELECT COUNT(DISTINCT m.estudiante_id) FROM matriculas m WHERE m.estado = 'activa' $sw", $sp),
        'mat_mes' => (int)val("SELECT COUNT(*) FROM matriculas m WHERE m.fecha_matricula >= ? $sw", array_merge([$mesIni], $sp)),
        'cobrado_mes' => (float)val("SELECT COALESCE(SUM(p.monto + p.interes),0) FROM pagos p JOIN cuotas c ON c.id = p.cuota_id JOIN matriculas m ON m.id = c.matricula_id WHERE p.anulado = 0 AND p.fecha_pago >= ? $sw", array_merge([$mesIni], $sp)),
        'cobrado_hoy' => (float)val("SELECT COALESCE(SUM(p.monto + p.interes),0) FROM pagos p JOIN cuotas c ON c.id = p.cuota_id JOIN matriculas m ON m.id = c.matricula_id WHERE p.anulado = 0 AND p.fecha_pago = ? $sw", array_merge([$hoy], $sp)),
        'por_vencer' => (float)val("SELECT COALESCE(SUM(c.monto - c.pagado),0) FROM cuotas c JOIN matriculas m ON m.id = c.matricula_id WHERE c.estado = 'pendiente' AND m.estado = 'activa' AND c.fecha_vencimiento BETWEEN ? AND (? + INTERVAL 7 DAY) $sw", array_merge([$hoy, $hoy], $sp)),
        'rangos' => [
            '1-30' => count(array_filter($mor, fn($r) => $r['dias'] <= 30)),
            '31-60' => count(array_filter($mor, fn($r) => $r['dias'] > 30 && $r['dias'] <= 60)),
            '61-90' => count(array_filter($mor, fn($r) => $r['dias'] > 60 && $r['dias'] <= 90)),
            '90+' => count(array_filter($mor, fn($r) => $r['dias'] > 90)),
        ],
        'actividad' => rows("SELECT u.id, u.nombre, r.nombre AS rol,
              (SELECT COUNT(*) FROM gestiones g WHERE g.usuario_id = u.id AND DATE(g.created_at) = CURDATE()) AS gestiones_hoy,
              (SELECT COUNT(*) FROM gestiones g WHERE g.usuario_id = u.id AND g.created_at >= (CURDATE() - INTERVAL 6 DAY)) AS gestiones_7d,
              (SELECT COUNT(*) FROM pagos p WHERE p.registrado_por = u.id AND p.anulado = 0 AND DATE(p.created_at) = CURDATE()) AS pagos_hoy,
              (SELECT COUNT(*) FROM matriculas m WHERE m.created_by = u.id AND DATE(m.created_at) = CURDATE()) AS matriculas_hoy,
              (SELECT MAX(a.created_at) FROM auditoria a WHERE a.usuario_id = u.id) AS ultima_accion
              FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE u.activo = 1 ORDER BY u.nombre"),
        'cumples' => rows("SELECT DISTINCT e.id, e.nombre, e.fecha_nacimiento, e.telefono1 FROM estudiantes e JOIN matriculas m ON m.estudiante_id = e.id
              WHERE m.estado = 'activa' AND e.fecha_nacimiento IS NOT NULL $sw
              AND DATE_FORMAT(e.fecha_nacimiento, '%m%d') IN (" . implode(',', array_map(fn($i) => "'" . date('md', strtotime("+$i day")) . "'", range(0, 6))) . ")
              ORDER BY DATE_FORMAT(e.fecha_nacimiento, '%m%d')", $sp),
        'prospectos' => row("SELECT COUNT(*) AS abiertos, SUM(e.proximo_contacto IS NOT NULL AND e.proximo_contacto <= CURDATE()) AS hoy, SUM(e.created_at >= ?) AS mes
              FROM estudiantes e WHERE NOT EXISTS (SELECT 1 FROM matriculas m WHERE m.estudiante_id = e.id) AND COALESCE(e.prospecto_estado, 'nuevo') IN ('nuevo','contactado','interesado')", [$mesIni]),
        'seguimientos' => can('prospectos.ver') ? seguimientos_pendientes(7, 12) : [],
        'ult_auditoria' => rows("SELECT * FROM auditoria WHERE accion <> 'login_fallido' ORDER BY id DESC LIMIT 12"),
    ];
    view('dashboard', $data);
}
