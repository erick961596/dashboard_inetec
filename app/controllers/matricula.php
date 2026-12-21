<?php
declare(strict_types=1);

const CAMPOS_ESTUDIANTE = ['nombre','cedula','fecha_nacimiento','email','telefono1','telefono2','provincia','canton','distrito','direccion'];
const CAMPOS_MATRICULA = ['curso_id','sede_id','admision_id','modalidad','fecha_matricula','monto_matricula','descuento_matricula','mensualidad','descuento_mensualidad','cantidad_cuotas','frecuencia','primer_vencimiento','observaciones'];

function estudiantes_index(): void {
    require_perm('estudiantes.ver');
    $where = 'EXISTS (SELECT 1 FROM matriculas mx WHERE mx.estudiante_id = e.id)'; $p = [];
    $u = current_user();
    if ($u['sede_id']) { $where .= ' AND (m.sede_id = ? OR m.id IS NULL)'; $p[] = (int)$u['sede_id']; }
    $b = (string)input('buscar');
    if ($b !== '') { $where .= ' AND (e.nombre LIKE ? OR e.cedula LIKE ? OR e.telefono1 LIKE ? OR e.email LIKE ?)'; array_push($p, "%$b%", "%$b%", "%$b%", "%$b%"); }
    if ($s = (int)input('sede')) { $where .= ' AND m.sede_id = ?'; $p[] = $s; }
    if ($c = (int)input('curso')) { $where .= ' AND m.curso_id = ?'; $p[] = $c; }
    if (in_array($est = (string)input('estado'), ['activa', 'finalizada', 'retirada'], true)) { $where .= ' AND m.estado = ?'; $p[] = $est; }
    $from = "FROM estudiantes e LEFT JOIN matriculas m ON m.estudiante_id = e.id LEFT JOIN cursos cu ON cu.id = m.curso_id LEFT JOIN sedes s ON s.id = m.sede_id WHERE $where";
    $total = (int)val("SELECT COUNT(DISTINCT e.id) $from", $p);
    $pg = paginate($total, 30);
    $lista = rows("SELECT e.id, e.nombre, e.cedula, e.telefono1, e.email, e.created_at,
        GROUP_CONCAT(DISTINCT CONCAT(cu.nombre, ' (', m.modalidad, ')') SEPARATOR ', ') AS cursos,
        GROUP_CONCAT(DISTINCT s.nombre SEPARATOR ', ') AS sedes,
        (SELECT COALESCE(SUM(c.monto - c.pagado),0) FROM cuotas c JOIN matriculas m2 ON m2.id = c.matricula_id WHERE m2.estudiante_id = e.id AND c.estado='pendiente' AND c.fecha_vencimiento < CURDATE() AND m2.estado='activa') AS vencido
        $from GROUP BY e.id ORDER BY e.created_at DESC, e.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
    view('estudiantes', ['title' => 'Estudiantes', 'lista' => $lista, 'pg' => $pg,
        'sedes' => rows('SELECT * FROM sedes ORDER BY nombre'), 'cursos' => rows('SELECT * FROM cursos ORDER BY nombre')]);
}

function catalogos_activos(): array {
    [$sw, $sp] = sede_scope('id');
    return [
        'cursos' => rows('SELECT * FROM cursos WHERE activo = 1 ORDER BY nombre'),
        'sedes' => rows("SELECT * FROM sedes WHERE activo = 1 $sw ORDER BY nombre", $sp),
        'admisiones' => rows("SELECT * FROM admisiones WHERE activo = 1 AND fecha_inicio >= (CURDATE() - INTERVAL 120 DAY) ORDER BY fecha_inicio"),
    ];
}

function matricula_form(): void {
    require_perm('matricula.crear');
    $est = null;
    if ($id = (int)input('estudiante')) $est = row('SELECT * FROM estudiantes WHERE id = ?', [$id]) ?? abort(404);
    $tipo = !$est && input('tipo') === 'prospecto' ? 'prospecto' : 'matricula';
    view('matricula_form', ['title' => $tipo === 'prospecto' ? 'Nuevo prospecto' : 'Nueva matrícula', 'est' => $est, 'tipo' => $tipo] + catalogos_activos());
}

function leer_estudiante(): array {
    $d = [];
    foreach (CAMPOS_ESTUDIANTE as $k) { $v = trim((string)($_POST[$k] ?? '')); $d[$k] = $v === '' ? null : mb_substr($v, 0, 255); }
    $d['cedula'] = $d['cedula'] ? preg_replace('/\s+/', '', $d['cedula']) : null;
    return $d;
}
function validar_estudiante(array $d, int $ignorarId = 0, bool $requiereCedula = true): array {
    $err = [];
    if (!$d['nombre']) $err[] = 'El nombre completo es obligatorio.';
    if (!$d['cedula']) { if ($requiereCedula) $err[] = 'La cédula es obligatoria.'; }
    elseif (val('SELECT id FROM estudiantes WHERE cedula = ? AND id <> ?', [$d['cedula'], $ignorarId])) $err[] = 'Ya existe un estudiante con esa cédula. Búsquelo y agregue la matrícula desde su ficha.';
    if ($d['fecha_nacimiento'] && !valid_date($d['fecha_nacimiento'])) $err[] = 'Fecha de nacimiento inválida.';
    if ($d['email'] && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Correo electrónico inválido.';
    if (!$d['telefono1']) $err[] = 'El teléfono 1 es obligatorio.';
    return $err;
}
function leer_matricula(): array {
    $m = [];
    foreach (CAMPOS_MATRICULA as $k) $m[$k] = trim((string)($_POST[$k] ?? ''));
    foreach (['monto_matricula','descuento_matricula','mensualidad','descuento_mensualidad'] as $k) $m[$k] = money_in($m[$k]);
    $m['curso_id'] = (int)$m['curso_id']; $m['sede_id'] = (int)$m['sede_id']; $m['admision_id'] = (int)$m['admision_id'] ?: null; $m['cantidad_cuotas'] = (int)$m['cantidad_cuotas'];
    if (!isset(frecuencias()[$m['frecuencia']])) $m['frecuencia'] = 'mensual';
    $m['observaciones'] = $m['observaciones'] === '' ? null : $m['observaciones'];
    return $m;
}
function validar_matricula(array $m, bool $nueva = true): array {
    $err = [];
    if (!val('SELECT id FROM cursos WHERE id = ?', [$m['curso_id']])) $err[] = 'Seleccione el curso técnico.';
    [$sw, $sp] = sede_scope('id');
    if (!val("SELECT id FROM sedes WHERE id = ? $sw", array_merge([$m['sede_id']], $sp))) $err[] = 'Seleccione una sede válida.';
    if (!in_array($m['modalidad'], ['presencial', 'virtual'], true)) $err[] = 'Seleccione la modalidad.';
    if ($m['admision_id'] && !val('SELECT id FROM admisiones WHERE id = ?', [$m['admision_id']])) $err[] = 'La admisión seleccionada no existe.';
    if ($nueva) {
        if (!valid_date($m['fecha_matricula'])) $err[] = 'Fecha de matrícula inválida.';
        if (!valid_date($m['primer_vencimiento'])) $err[] = 'Indique la fecha de la primera mensualidad.';
        if ($m['cantidad_cuotas'] < 0 || $m['cantidad_cuotas'] > 120) $err[] = 'Cantidad de mensualidades inválida.';
    }
    foreach (['monto_matricula','descuento_matricula','mensualidad','descuento_mensualidad'] as $k) if ($m[$k] < 0) $err[] = 'Los montos no pueden ser negativos.';
    if ($m['descuento_matricula'] > $m['monto_matricula']) $err[] = 'El descuento de matrícula no puede ser mayor al monto.';
    if ($m['descuento_mensualidad'] > $m['mensualidad']) $err[] = 'El descuento de mensualidad no puede ser mayor a la mensualidad.';
    return array_unique($err);
}

function matricula_store(): void {
    $u = require_perm('matricula.crear');
    if (input('tipo') === 'prospecto') { prospecto_store($u); return; }
    $estId = (int)input('estudiante_id');
    $m = leer_matricula();
    $err = validar_matricula($m);
    if (!$estId) { $d = leer_estudiante(); $err = array_merge(validar_estudiante($d), $err); }
    elseif (!($existe = row('SELECT id, cedula FROM estudiantes WHERE id = ?', [$estId]))) $err[] = 'Estudiante no encontrado.';
    elseif (!$existe['cedula']) {
        // Prospecto sin cédula: se pide al matricularlo
        $ced = preg_replace('/\s+/', '', (string)input('cedula_existente'));
        if ($ced === '') $err[] = 'Indique la cédula del estudiante para matricularlo.';
        elseif (val('SELECT id FROM estudiantes WHERE cedula = ? AND id <> ?', [$ced, $estId])) $err[] = 'Ya existe otro estudiante con esa cédula.';
    }
    if ($err) { keep_old(); foreach ($err as $x) flash('error', $x); redirect('matricula/nueva', $estId ? ['estudiante' => $estId] : []); }

    db()->beginTransaction();
    if (!$estId) {
        q('INSERT INTO estudiantes (' . implode(',', CAMPOS_ESTUDIANTE) . ', created_by) VALUES (' . str_repeat('?,', count(CAMPOS_ESTUDIANTE)) . '?)',
          array_merge(array_values($d), [$u['id']]));
        $estId = (int)db()->lastInsertId();
        audit('crear', 'estudiante', $estId, 'Registró al estudiante ' . $d['nombre'] . ' (' . $d['cedula'] . ')', null, $d);
    }
    if (!empty($ced)) {
        q('UPDATE estudiantes SET cedula = ?, updated_at = NOW() WHERE id = ?', [$ced, $estId]);
        audit('editar', 'estudiante', $estId, 'Agregó la cédula al matricular', ['cedula' => null], ['cedula' => $ced]);
    }
    $prev = val('SELECT prospecto_estado FROM estudiantes WHERE id = ?', [$estId]);
    if ($prev !== null && $prev !== 'matriculado') {
        q("UPDATE estudiantes SET prospecto_estado = 'matriculado', proximo_contacto = NULL WHERE id = ?", [$estId]);
        audit('convertir', 'estudiante', $estId, 'El prospecto pasó a estudiante matriculado', ['prospecto_estado' => $prev], ['prospecto_estado' => 'matriculado']);
    }
    q('INSERT INTO matriculas (estudiante_id, ' . implode(',', CAMPOS_MATRICULA) . ', created_by) VALUES (?,' . str_repeat('?,', count(CAMPOS_MATRICULA)) . '?)',
      array_merge([$estId], array_values($m), [$u['id']]));
    $mid = (int)db()->lastInsertId();
    generar_cuotas($mid, $m);
    $curso = val('SELECT nombre FROM cursos WHERE id = ?', [$m['curso_id']]);
    $nombre = val('SELECT nombre FROM estudiantes WHERE id = ?', [$estId]);
    audit('crear', 'matricula', $mid, "Matriculó a $nombre en $curso ({$m['modalidad']})", null, $m);
    $nota = trim((string)input('gestion_nota'));
    if ($nota !== '') {
        q('INSERT INTO gestiones (estudiante_id, matricula_id, area, canal, resultado, nota, usuario_id) VALUES (?,?,?,?,?,?,?)',
          [$estId, $mid, 'matricula', input('gestion_canal') ?: 'Presencial', null, $nota, $u['id']]);
    }
    db()->commit();
    clear_old();
    flash('ok', 'Matrícula registrada correctamente.');
    redirect('estudiantes/' . $estId);
}

function estudiante_visible(int $id): array {
    $e = row('SELECT e.*, u.nombre AS creado_por FROM estudiantes e LEFT JOIN usuarios u ON u.id = e.created_by WHERE e.id = ?', [$id]) ?? abort(404, 'Estudiante no encontrado');
    $u = current_user();
    if ($u['sede_id'] && val('SELECT COUNT(*) FROM matriculas WHERE estudiante_id = ?', [$id]) > 0
        && !val('SELECT id FROM matriculas WHERE estudiante_id = ? AND sede_id = ?', [$id, $u['sede_id']])) abort(403, 'Este estudiante pertenece a otra sede.');
    return $e;
}

function estudiante_show(int $id): void {
    require_perm('estudiantes.ver', 'cobros.ver');
    $e = estudiante_visible($id);
    $mats = rows('SELECT m.*, cu.nombre AS curso, s.nombre AS sede, u.nombre AS creado_por, a.nombre AS admision, a.fecha_inicio AS admision_inicio FROM matriculas m JOIN cursos cu ON cu.id = m.curso_id JOIN sedes s ON s.id = m.sede_id LEFT JOIN admisiones a ON a.id = m.admision_id LEFT JOIN usuarios u ON u.id = m.created_by WHERE m.estudiante_id = ? ORDER BY m.id DESC', [$id]);
    $cuotas = [];
    foreach (rows('SELECT c.* FROM cuotas c JOIN matriculas m ON m.id = c.matricula_id WHERE m.estudiante_id = ? ORDER BY c.matricula_id DESC, c.numero', [$id]) as $c) $cuotas[$c['matricula_id']][] = enrich_cuota($c);
    $resumen = ['vencido' => 0, 'interes' => 0, 'cuotas_vencidas' => 0, 'dias' => 0];
    foreach ($mats as $m) if ($m['estado'] === 'activa') foreach ($cuotas[$m['id']] ?? [] as $c) if ($c['dias'] > 0) {
        $resumen['vencido'] += $c['saldo']; $resumen['interes'] += $c['interes']; $resumen['cuotas_vencidas']++; $resumen['dias'] = max($resumen['dias'], $c['dias']);
    }
    view('estudiante', [
        'title' => $mats ? $e['nombre'] : 'Prospecto', 'e' => $e, 'cursos' => rows('SELECT id, nombre FROM cursos WHERE activo = 1 ORDER BY nombre'), 'sedesAll' => rows('SELECT id, nombre FROM sedes WHERE activo = 1 ORDER BY nombre'), 'mats' => $mats, 'cuotas' => $cuotas, 'resumen' => $resumen,
        'pagos' => rows('SELECT p.*, c.concepto, c.matricula_id, u.nombre AS usuario, ua.nombre AS anulado_por_nombre FROM pagos p JOIN cuotas c ON c.id = p.cuota_id JOIN matriculas m ON m.id = c.matricula_id LEFT JOIN usuarios u ON u.id = p.registrado_por LEFT JOIN usuarios ua ON ua.id = p.anulado_por WHERE m.estudiante_id = ? ORDER BY p.id DESC', [$id]),
        'gestiones' => rows('SELECT g.*, u.nombre AS usuario FROM gestiones g LEFT JOIN usuarios u ON u.id = g.usuario_id WHERE g.estudiante_id = ? ORDER BY g.id DESC', [$id]),
        'correos' => rows('SELECT c.*, u.nombre AS usuario FROM correos c LEFT JOIN usuarios u ON u.id = c.usuario_id WHERE c.estudiante_id = ? ORDER BY c.id DESC LIMIT 20', [$id]),
        'historial' => can('auditoria.ver') ? rows("SELECT * FROM auditoria WHERE (entidad = 'estudiante' AND entidad_id = ?) OR (entidad = 'matricula' AND entidad_id IN (SELECT id FROM matriculas WHERE estudiante_id = ?)) OR (entidad = 'pago' AND entidad_id IN (SELECT p.id FROM pagos p JOIN cuotas c ON c.id = p.cuota_id JOIN matriculas m ON m.id = c.matricula_id WHERE m.estudiante_id = ?)) ORDER BY id DESC LIMIT 50", [$id, $id, $id]) : [],
    ]);
}

function estudiante_edit(int $id): void {
    require_perm('matricula.editar');
    view('estudiante_form', ['title' => 'Editar estudiante', 'e' => estudiante_visible($id)]);
}

function estudiante_update(int $id): void {
    require_perm('matricula.editar');
    $antes = estudiante_visible($id);
    $d = leer_estudiante();
    $err = validar_estudiante($d, $id);
    if ($err) { keep_old(); foreach ($err as $x) flash('error', $x); redirect("estudiantes/$id/editar"); }
    $set = implode(', ', array_map(fn($k) => "$k = ?", CAMPOS_ESTUDIANTE));
    q("UPDATE estudiantes SET $set, updated_at = NOW() WHERE id = ?", array_merge(array_values($d), [$id]));
    audit('editar', 'estudiante', $id, 'Editó los datos de ' . $d['nombre'], array_intersect_key($antes, $d), $d);
    clear_old();
    flash('ok', 'Datos actualizados.');
    redirect("estudiantes/$id");
}

function matricula_edit(int $id): void {
    require_perm('matricula.editar');
    $m = row('SELECT * FROM matriculas WHERE id = ?', [$id]) ?? abort(404);
    $e = estudiante_visible((int)$m['estudiante_id']);
    $cat = catalogos_activos();
    $cat['admisiones'] = rows('SELECT * FROM admisiones WHERE activo = 1 OR id = ? ORDER BY fecha_inicio DESC', [(int)$m['admision_id']]);
    view('matricula_edit', ['title' => 'Editar matrícula', 'm' => $m, 'e' => $e] + $cat);
}

function matricula_update(int $id): void {
    require_perm('matricula.editar');
    $antes = row('SELECT * FROM matriculas WHERE id = ?', [$id]) ?? abort(404);
    estudiante_visible((int)$antes['estudiante_id']);
    $m = leer_matricula();
    $err = validar_matricula($m, false);
    $estado = (string)input('estado');
    if (!in_array($estado, ['activa', 'finalizada', 'retirada'], true)) $err[] = 'Estado inválido.';
    if ($err) { foreach ($err as $x) flash('error', $x); redirect("matriculas/$id/editar"); }
    $nuevo = ['curso_id' => $m['curso_id'], 'sede_id' => $m['sede_id'], 'admision_id' => $m['admision_id'], 'modalidad' => $m['modalidad'], 'estado' => $estado,
        'monto_matricula' => $m['monto_matricula'], 'descuento_matricula' => $m['descuento_matricula'],
        'mensualidad' => $m['mensualidad'], 'descuento_mensualidad' => $m['descuento_mensualidad'], 'observaciones' => $m['observaciones']];
    db()->beginTransaction();
    $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($nuevo)));
    q("UPDATE matriculas SET $set, updated_at = NOW() WHERE id = ?", array_merge(array_values($nuevo), [$id]));
    // Ajustar montos de cuotas pendientes sin abonos si cambiaron precios o descuentos
    $netoMes = max(0, $m['mensualidad'] - $m['descuento_mensualidad']);
    $netoMat = max(0, $m['monto_matricula'] - $m['descuento_matricula']);
    $ajustadas = 0;
    if ($netoMes != (float)$antes['mensualidad'] - (float)$antes['descuento_mensualidad'])
        $ajustadas += q("UPDATE cuotas SET monto = ? WHERE matricula_id = ? AND numero > 0 AND estado = 'pendiente' AND pagado = 0", [$netoMes, $id])->rowCount();
    if ($netoMat != (float)$antes['monto_matricula'] - (float)$antes['descuento_matricula'])
        $ajustadas += q("UPDATE cuotas SET monto = ? WHERE matricula_id = ? AND numero = 0 AND estado = 'pendiente' AND pagado = 0", [$netoMat, $id])->rowCount();
    // Al retirar o finalizar, se anulan las cuotas pendientes sin abonos futuras
    if ($estado === 'retirada' && $antes['estado'] !== 'retirada') {
        $ajustadas += q("UPDATE cuotas SET estado = 'anulada' WHERE matricula_id = ? AND estado = 'pendiente' AND pagado = 0 AND fecha_vencimiento > CURDATE()", [$id])->rowCount();
    }
    $nombre = val('SELECT nombre FROM estudiantes WHERE id = ?', [$antes['estudiante_id']]);
    audit('editar', 'matricula', $id, "Editó la matrícula #$id de $nombre" . ($ajustadas ? " ($ajustadas cuota(s) ajustadas)" : ''), array_intersect_key($antes, $nuevo), $nuevo);
    db()->commit();
    flash('ok', 'Matrícula actualizada.' . ($ajustadas ? " Se ajustaron $ajustadas cuota(s) pendientes." : ''));
    redirect('estudiantes/' . $antes['estudiante_id']);
}

function gestion_store(int $id): void {
    $u = require_perm('gestiones.crear');
    estudiante_visible($id);
    $nota = trim((string)input('nota'));
    $area = input('area') === 'cobro' && can('cobros.ver') ? 'cobro' : 'matricula';
    $canal = in_array(input('canal'), canales_gestion(), true) ? input('canal') : 'Nota interna';
    $res = in_array(input('resultado'), resultados_gestion(), true) ? input('resultado') : null;
    $mid = (int)input('matricula_id') ?: null;
    if ($mid && !val('SELECT id FROM matriculas WHERE id = ? AND estudiante_id = ?', [$mid, $id])) $mid = null;
    if ($nota === '') { flash('error', 'Escriba la nota de la gestión.'); redirect("estudiantes/$id#gestiones"); }
    q('INSERT INTO gestiones (estudiante_id, matricula_id, area, canal, resultado, nota, usuario_id) VALUES (?,?,?,?,?,?,?)',
      [$id, $mid, $area, $canal, $res, mb_substr($nota, 0, 5000), $u['id']]);
    $gid = (int)db()->lastInsertId();
    audit('crear', 'gestion', $gid, "Anotó gestión de $area ($canal" . ($res ? ", $res" : '') . ') para el estudiante #' . $id);
    flash('ok', 'Gestión guardada con fecha y hora.');
    redirect("estudiantes/$id#gestiones");
}

function correo_cobro(int $id): void {
    $u = require_perm('correos.enviar');
    $e = estudiante_visible($id);
    if (!$e['email']) { flash('error', 'El estudiante no tiene correo registrado.'); redirect("estudiantes/$id"); }
    [$mor] = morosidad([]);
    $r = null;
    foreach ($mor as $x) if ((int)$x['estudiante_id'] === $id) $r = $x;
    if (!$r) { flash('error', 'El estudiante no tiene cuotas vencidas.'); redirect("estudiantes/$id"); }
    $vars = ['nombre' => $e['nombre'], 'cuotas' => $r['cuotas'], 'dias' => $r['dias'], 'saldo' => money($r['saldo']), 'interes' => money($r['interes']), 'total' => money($r['total']), 'curso' => $r['curso']];
    $asunto = plantilla(setting('plantilla_cobro_asunto'), $vars);
    $cuerpo = trim((string)input('mensaje')) ?: plantilla(setting('plantilla_cobro_cuerpo'), $vars);
    $err = send_and_log($id, 'cobro', $e['email'], $asunto, $cuerpo, (int)$u['id']);
    $nota = $err ? "Intento de envío de correo de cobro a {$e['email']} falló: $err" : "Se envió correo de cobro a {$e['email']} ({$r['cuotas']} cuota(s), total " . money($r['total']) . ').';
    q('INSERT INTO gestiones (estudiante_id, area, canal, resultado, nota, usuario_id) VALUES (?,?,?,?,?,?)', [$id, 'cobro', 'Correo', $err ? 'Otro' : 'Espera respuesta', $nota, $u['id']]);
    audit('enviar_correo', 'estudiante', $id, $nota);
    flash($err ? 'error' : 'ok', $err ? 'No se pudo enviar: ' . $err : 'Correo de cobro enviado y anotado en gestiones.');
    back("estudiantes/$id");
}

function api_cedula(): void {
    require_perm('estudiantes.ver');
    header('Content-Type: application/json');
    $c = preg_replace('/\s+/', '', (string)input('c'));
    $e = $c ? row('SELECT id, nombre FROM estudiantes WHERE cedula = ?', [$c]) : null;
    echo json_encode($e ? ['existe' => true, 'id' => $e['id'], 'nombre' => $e['nombre'], 'url' => url('estudiantes/' . $e['id'])] : ['existe' => false]);
}
