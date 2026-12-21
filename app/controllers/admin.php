<?php
declare(strict_types=1);

function usuarios_index(): void {
    require_perm('usuarios.admin');
    view('usuarios', ['title' => 'Usuarios', 'lista' => rows('SELECT u.*, r.nombre AS rol, s.nombre AS sede FROM usuarios u JOIN roles r ON r.id = u.rol_id LEFT JOIN sedes s ON s.id = u.sede_id ORDER BY u.activo DESC, u.nombre')]);
}

function usuario_form(int $id = 0): void {
    require_perm('usuarios.admin');
    $usr = $id ? (row('SELECT * FROM usuarios WHERE id = ?', [$id]) ?? abort(404)) : null;
    view('usuario_form', ['title' => $usr ? 'Editar usuario' : 'Nuevo usuario', 'usr' => $usr,
        'roles' => rows('SELECT * FROM roles ORDER BY id'), 'sedes' => rows('SELECT * FROM sedes ORDER BY nombre')]);
}

function usuario_save(int $id = 0): void {
    $me = require_perm('usuarios.admin');
    $antes = $id ? (row('SELECT * FROM usuarios WHERE id = ?', [$id]) ?? abort(404)) : null;
    $d = ['nombre' => (string)input('nombre'), 'usuario' => strtolower((string)input('usuario')), 'email' => (string)input('email') ?: null,
          'rol_id' => (int)input('rol_id'), 'sede_id' => (int)input('sede_id') ?: null, 'activo' => input('activo') === '1' ? 1 : 0];
    $pass = (string)($_POST['password'] ?? '');
    $err = [];
    if ($d['nombre'] === '') $err[] = 'El nombre es obligatorio.';
    if (!preg_match('/^[a-z0-9._-]{3,60}$/', $d['usuario'])) $err[] = 'El usuario debe tener 3 a 60 letras, números, punto, guion o guion bajo.';
    elseif (val('SELECT id FROM usuarios WHERE usuario = ? AND id <> ?', [$d['usuario'], $id])) $err[] = 'Ese nombre de usuario ya existe.';
    if ($d['email'] && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Correo inválido.';
    if (!val('SELECT id FROM roles WHERE id = ?', [$d['rol_id']])) $err[] = 'Seleccione un rol.';
    if ((!$id || $pass !== '') && mb_strlen($pass) < 8) $err[] = 'La contraseña debe tener al menos 8 caracteres.';
    if ($id === (int)$me['id'] && (!$d['activo'] || $d['rol_id'] !== (int)$me['rol_id'])) $err[] = 'No puede desactivarse ni cambiarse el rol a sí mismo.';
    if ($err) { keep_old(); foreach ($err as $x) flash('error', $x); redirect($id ? "usuarios/$id" : 'usuarios/nuevo'); }
    if ($id) {
        $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($d)));
        q("UPDATE usuarios SET $set WHERE id = ?", array_merge(array_values($d), [$id]));
        if ($pass !== '') q('UPDATE usuarios SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
        audit('editar', 'usuario', $id, "Editó el usuario {$d['usuario']}" . ($pass !== '' ? ' y cambió su contraseña' : ''), array_intersect_key($antes, $d), $d);
    } else {
        q('INSERT INTO usuarios (nombre, usuario, email, rol_id, sede_id, activo, password_hash) VALUES (?,?,?,?,?,?,?)', array_merge(array_values($d), [password_hash($pass, PASSWORD_DEFAULT)]));
        $id = (int)db()->lastInsertId();
        audit('crear', 'usuario', $id, "Creó el usuario {$d['usuario']}", null, $d);
    }
    clear_old();
    flash('ok', 'Usuario guardado.');
    redirect('usuarios');
}

function roles_index(): void {
    require_perm('roles.admin');
    $rp = [];
    foreach (rows('SELECT * FROM rol_permisos') as $r) $rp[$r['rol_id']][$r['permiso_id']] = true;
    view('roles', ['title' => 'Roles y permisos', 'roles' => rows('SELECT r.*, (SELECT COUNT(*) FROM usuarios u WHERE u.rol_id = r.id) AS usuarios FROM roles r ORDER BY id'),
        'permisos' => rows('SELECT * FROM permisos ORDER BY grupo, id'), 'rp' => $rp]);
}

function roles_save(): void {
    require_perm('roles.admin');
    db()->beginTransaction();
    if (($nuevo = trim((string)input('nuevo_rol'))) !== '') {
        if (val('SELECT id FROM roles WHERE nombre = ?', [$nuevo])) { flash('error', 'Ya existe un rol con ese nombre.'); }
        else { q('INSERT INTO roles (nombre) VALUES (?)', [mb_substr($nuevo, 0, 60)]); audit('crear', 'rol', (int)db()->lastInsertId(), "Creó el rol $nuevo"); }
    }
    $perm = rows('SELECT id, clave FROM permisos');
    $claves = array_column($perm, 'clave', 'id');
    $sel = (array)($_POST['p'] ?? []);
    foreach (rows('SELECT * FROM roles') as $r) {
        $rid = (int)$r['id'];
        if (!isset($_POST['roles_enviados'][$rid])) continue;
        $antes = array_map('intval', array_column(rows('SELECT permiso_id FROM rol_permisos WHERE rol_id = ?', [$rid]), 'permiso_id'));
        $nuevos = array_values(array_filter(array_map('intval', array_keys((array)($sel[$rid] ?? []))), fn($x) => isset($claves[$x])));
        if ($rid === 1) $nuevos = array_keys($claves); // el Administrador siempre conserva todo
        sort($antes); sort($nuevos);
        if ($antes === $nuevos) continue;
        q('DELETE FROM rol_permisos WHERE rol_id = ?', [$rid]);
        foreach ($nuevos as $pid) q('INSERT INTO rol_permisos (rol_id, permiso_id) VALUES (?,?)', [$rid, $pid]);
        $add = array_map(fn($x) => $claves[$x], array_diff($nuevos, $antes));
        $rem = array_map(fn($x) => $claves[$x], array_diff($antes, $nuevos));
        audit('editar', 'rol', $rid, "Cambió permisos del rol {$r['nombre']}", null, ['agregados' => array_values($add), 'quitados' => array_values($rem)]);
    }
    db()->commit();
    flash('ok', 'Permisos guardados.');
    redirect('roles');
}

function catalogos_index(): void {
    require_perm('catalogos.admin');
    $tab = in_array(input('tab'), ['admisiones', 'cursos', 'sedes'], true) ? input('tab') : 'admisiones';
    view('catalogos', ['title' => 'Sedes, cursos y admisiones', 'tab' => $tab,
        'sedes' => rows("SELECT s.*, (SELECT COUNT(*) FROM matriculas m WHERE m.sede_id = s.id AND m.estado = 'activa') AS activas FROM sedes s ORDER BY s.activo DESC, s.nombre"),
        'cursos' => rows("SELECT c.*, (SELECT COUNT(*) FROM matriculas m WHERE m.curso_id = c.id AND m.estado = 'activa') AS activas,
            (SELECT COUNT(*) FROM estudiantes e WHERE e.curso_interes_id = c.id AND e.prospecto_estado IS NOT NULL AND e.prospecto_estado NOT IN ('matriculado','no_interesado')) AS interesados
            FROM cursos c ORDER BY c.activo DESC, c.nombre"),
        'admisiones' => rows("SELECT a.*, c.nombre AS curso, s.nombre AS sede,
            (SELECT COUNT(*) FROM matriculas m WHERE m.admision_id = a.id) AS matriculas,
            (SELECT COUNT(*) FROM matriculas m WHERE m.admision_id = a.id AND m.estado = 'activa') AS activas,
            (SELECT COUNT(*) FROM matriculas m WHERE m.admision_id = a.id AND m.estado = 'retirada') AS retiradas,
            (SELECT COUNT(DISTINCT m.estudiante_id) FROM matriculas m JOIN cuotas q ON q.matricula_id = m.id
                WHERE m.admision_id = a.id AND m.estado = 'activa' AND q.estado = 'pendiente' AND q.fecha_vencimiento < CURDATE()) AS morosos
            FROM admisiones a LEFT JOIN cursos c ON c.id = a.curso_id LEFT JOIN sedes s ON s.id = a.sede_id ORDER BY a.activo DESC, a.fecha_inicio DESC")]);
}

function sede_save(): void {
    require_perm('catalogos.admin');
    $id = (int)input('id');
    $d = ['nombre' => mb_substr((string)input('nombre'), 0, 120), 'direccion' => (string)input('direccion') ?: null, 'activo' => input('activo') === '0' ? 0 : 1];
    if ($d['nombre'] === '') { flash('error', 'El nombre de la sede es obligatorio.'); redirect('catalogos', ['tab' => 'sedes']); }
    if ($id) { $a = row('SELECT * FROM sedes WHERE id = ?', [$id]) ?? abort(404); q('UPDATE sedes SET nombre = ?, direccion = ?, activo = ? WHERE id = ?', [...array_values($d), $id]); audit('editar', 'sede', $id, "Editó la sede {$d['nombre']}", array_intersect_key($a, $d), $d); }
    else { q('INSERT INTO sedes (nombre, direccion, activo) VALUES (?,?,?)', array_values($d)); audit('crear', 'sede', (int)db()->lastInsertId(), "Creó la sede {$d['nombre']}", null, $d); }
    flash('ok', 'Sede guardada.');
    redirect('catalogos', ['tab' => 'sedes']);
}

function curso_save(): void {
    require_perm('catalogos.admin');
    $id = (int)input('id');
    $d = ['nombre' => mb_substr((string)input('nombre'), 0, 150), 'duracion_meses' => max(0, (int)input('duracion_meses')),
          'matricula_base' => money_in(input('matricula_base')), 'mensualidad_base' => money_in(input('mensualidad_base')), 'activo' => input('activo') === '0' ? 0 : 1];
    if ($d['nombre'] === '') { flash('error', 'El nombre del curso es obligatorio.'); redirect('catalogos', ['tab' => 'cursos']); }
    if ($id) { $a = row('SELECT * FROM cursos WHERE id = ?', [$id]) ?? abort(404); q('UPDATE cursos SET nombre = ?, duracion_meses = ?, matricula_base = ?, mensualidad_base = ?, activo = ? WHERE id = ?', [...array_values($d), $id]); audit('editar', 'curso', $id, "Editó el curso {$d['nombre']}", array_intersect_key($a, $d), $d); }
    else { q('INSERT INTO cursos (nombre, duracion_meses, matricula_base, mensualidad_base, activo) VALUES (?,?,?,?,?)', array_values($d)); audit('crear', 'curso', (int)db()->lastInsertId(), "Creó el curso {$d['nombre']}", null, $d); }
    flash('ok', 'Curso guardado.');
    redirect('catalogos', ['tab' => 'cursos']);
}

function admision_save(): void {
    require_perm('catalogos.admin');
    $id = (int)input('id');
    $f = (string)input('fecha_inicio');
    $d = ['nombre' => mb_substr(trim((string)input('nombre')), 0, 120), 'fecha_inicio' => $f, 'dia_cobro' => min(28, max(1, (int)input('dia_cobro') ?: 1)), 'frecuencia' => input('frecuencia') === 'mensual' ? 'mensual' : 'cada4',
          'curso_id' => (int)input('curso_id') ?: null, 'sede_id' => (int)input('sede_id') ?: null, 'activo' => input('activo') === '0' ? 0 : 1];
    if (!valid_date($f)) { flash('error', 'Indique la fecha de inicio de la admisión.'); redirect('catalogos', ['tab' => 'admisiones']); }
    if ($d['nombre'] === '') $d['nombre'] = 'Admisión ' . fdate($f);
    if ($id) {
        $a = row('SELECT * FROM admisiones WHERE id = ?', [$id]) ?? abort(404);
        q('UPDATE admisiones SET nombre = ?, fecha_inicio = ?, dia_cobro = ?, frecuencia = ?, curso_id = ?, sede_id = ?, activo = ? WHERE id = ?', [...array_values($d), $id]);
        audit('editar', 'admision', $id, "Editó la admisión {$d['nombre']}", array_intersect_key($a, $d), $d);
    } else {
        q('INSERT INTO admisiones (nombre, fecha_inicio, dia_cobro, frecuencia, curso_id, sede_id, activo) VALUES (?,?,?,?,?,?,?)', array_values($d));
        audit('crear', 'admision', (int)db()->lastInsertId(), "Creó la admisión {$d['nombre']} (inicia " . fdate($f) . ', ' . ($d['frecuencia'] === 'cada4' ? 'cobro cada 4 semanas' : "cobro los días {$d['dia_cobro']}") . ')', null, $d);
    }
    flash('ok', 'Admisión guardada.');
    redirect('catalogos', ['tab' => 'admisiones']);
}

const CONFIG_CAMPOS = ['institucion_nombre','dia_cobro_general','frecuencia_cobro_general','monto_certificado','moneda','mora_interes_desde','mora_tasa_mensual','mora_dias_gracia','comprobante_obligatorio','recordatorio_dias_antes','recordatorio_auto_mora','recordatorio_mora_cada_dias',
    'correo_remitente','correo_remitente_nombre','correo_copia_admin','smtp_host','smtp_puerto','smtp_seguridad','smtp_usuario','smtp_clave',
    'plantilla_recordatorio_asunto','plantilla_recordatorio_cuerpo','plantilla_cobro_asunto','plantilla_cobro_cuerpo','plantilla_vencimiento_asunto','plantilla_vencimiento_cuerpo'];

function config_form(): void {
    require_perm('config.admin');
    $c = [];
    foreach (CONFIG_CAMPOS as $k) $c[$k] = setting($k);
    $ultimoCron = val("SELECT MAX(created_at) FROM auditoria WHERE accion = 'cron'");
    view('configuracion', ['title' => 'Configuración', 'c' => $c, 'ultimoCron' => $ultimoCron]);
}

function config_save(): void {
    require_perm('config.admin');
    $antes = []; $despues = [];
    foreach (CONFIG_CAMPOS as $k) {
        if (!array_key_exists($k, $_POST)) continue;
        $v = trim((string)$_POST[$k]);
        if ($k === 'smtp_clave' && $v === '') continue; // dejar en blanco = no cambiar
        if (in_array($k, ['mora_tasa_mensual'], true)) $v = (string)max(0, (float)str_replace(',', '.', $v));
        if (in_array($k, ['mora_dias_gracia','recordatorio_dias_antes','recordatorio_mora_cada_dias','smtp_puerto'], true)) $v = (string)max(0, (int)$v);
        if ($k === 'frecuencia_cobro_general' && !isset(frecuencias()[$v])) $v = 'mensual';
        if ($k === 'mora_interes_desde' && $v !== 'vencimiento') $v = 'gracia';
        if ($k === 'monto_certificado') $v = (string)max(0, money_in($v));
        if ($k === 'dia_cobro_general') $v = $v === '' ? '' : (string)min(28, max(1, (int)$v));
        $old = setting($k);
        if ($old === $v) continue;
        q('INSERT INTO configuracion (clave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)', [$k, $v]);
        $antes[$k] = $k === 'smtp_clave' ? '***' : $old; $despues[$k] = $k === 'smtp_clave' ? '(cambiada)' : $v;
    }
    if ($despues) audit('editar', 'configuracion', null, 'Cambió la configuración: ' . implode(', ', array_keys($despues)), $antes, $despues);
    flash('ok', 'Configuración guardada.');
    redirect('configuracion');
}

function config_test_mail(): void {
    $u = require_perm('config.admin');
    $to = (string)input('para') ?: ($u['email'] ?? '');
    $err = send_and_log(null, 'prueba', $to, 'Prueba de correo - ' . setting('institucion_nombre'), "Este es un correo de prueba enviado desde el sistema.\n\nSi lo recibió, la configuración funciona.", (int)$u['id']);
    flash($err ? 'error' : 'ok', $err ? "Falló el envío: $err" : "Correo de prueba enviado a $to.");
    redirect('configuracion');
}

function auditoria_index(): void {
    require_perm('auditoria.ver');
    [$desde, $hasta] = filtros_fecha();
    $w = 'DATE(a.created_at) BETWEEN ? AND ?'; $p = [$desde, $hasta];
    if ($uid = (int)input('usuario')) { $w .= ' AND a.usuario_id = ?'; $p[] = $uid; }
    if (($ent = (string)input('entidad')) !== '') { $w .= ' AND a.entidad = ?'; $p[] = $ent; }
    if (($ac = (string)input('accion')) !== '') { $w .= ' AND a.accion = ?'; $p[] = $ac; }
    if (($b = (string)input('buscar')) !== '') { $w .= ' AND a.descripcion LIKE ?'; $p[] = "%$b%"; }
    $pg = paginate((int)val("SELECT COUNT(*) FROM auditoria a WHERE $w", $p), 50);
    view('auditoria', ['title' => 'Bitácora de auditoría', 'desde' => $desde, 'hasta' => $hasta, 'pg' => $pg,
        'lista' => rows("SELECT a.* FROM auditoria a WHERE $w ORDER BY a.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p),
        'usuarios' => rows('SELECT id, nombre FROM usuarios ORDER BY nombre'),
        'entidades' => array_column(rows('SELECT DISTINCT entidad FROM auditoria ORDER BY entidad'), 'entidad'),
        'acciones' => array_column(rows('SELECT DISTINCT accion FROM auditoria ORDER BY accion'), 'accion')]);
}
