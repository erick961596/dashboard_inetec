<?php
declare(strict_types=1);

function cobros_index(): void {
    require_perm('cobros.ver');
    $f = ['sede' => (int)input('sede'), 'curso' => (int)input('curso'), 'buscar' => (string)input('buscar'), 'dias_min' => (int)input('dias_min')];
    [$lista, $tot] = morosidad($f);
    $sinGestionHoy = (string)input('pendientes_hoy') === '1';
    if ($sinGestionHoy) $lista = array_values(array_filter($lista, fn($r) => empty($r['ultima']) || substr($r['ultima']['created_at'], 0, 10) !== date('Y-m-d')));
    view('cobros', ['title' => 'Gestiones de cobro', 'lista' => $lista, 'tot' => $tot, 'f' => $f, 'sinGestionHoy' => $sinGestionHoy,
        'sedes' => rows('SELECT * FROM sedes ORDER BY nombre'), 'cursos' => rows('SELECT * FROM cursos ORDER BY nombre')]);
}

function filtros_fecha(): array {
    $desde = valid_date((string)input('desde')) ? (string)input('desde') : date('Y-m-01');
    $hasta = valid_date((string)input('hasta')) ? (string)input('hasta') : date('Y-m-d');
    return [$desde, $hasta];
}

function gestiones_where(): array {
    [$desde, $hasta] = filtros_fecha();
    $w = 'DATE(g.created_at) BETWEEN ? AND ?'; $p = [$desde, $hasta];
    if ($uid = (int)input('usuario')) { $w .= ' AND g.usuario_id = ?'; $p[] = $uid; }
    if (in_array($a = (string)input('area'), ['matricula', 'cobro'], true)) { $w .= ' AND g.area = ?'; $p[] = $a; }
    $u = current_user();
    if ($u && $u['sede_id']) { $w .= ' AND (m.sede_id = ? OR m.sede_id IS NULL)'; $p[] = (int)$u['sede_id']; }
    return [$w, $p, $desde, $hasta];
}

function gestiones_index(): void {
    require_perm('cobros.ver', 'dashboard.ver');
    [$w, $p, $desde, $hasta] = gestiones_where();
    $from = "FROM gestiones g JOIN estudiantes e ON e.id = g.estudiante_id LEFT JOIN usuarios u ON u.id = g.usuario_id
             LEFT JOIN matriculas m ON m.id = (SELECT MAX(id) FROM matriculas WHERE estudiante_id = g.estudiante_id) WHERE $w";
    $pg = paginate((int)val("SELECT COUNT(*) $from", $p), 50);
    view('gestiones', ['title' => 'Bitácora de gestiones', 'desde' => $desde, 'hasta' => $hasta, 'pg' => $pg,
        'lista' => rows("SELECT g.*, e.nombre AS estudiante, e.cedula, u.nombre AS usuario $from ORDER BY g.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p),
        'resumen' => rows("SELECT u.nombre AS usuario, g.area, COUNT(*) AS total $from GROUP BY u.nombre, g.area ORDER BY total DESC", $p),
        'usuarios' => rows('SELECT id, nombre FROM usuarios ORDER BY nombre')]);
}

function pagos_where(): array {
    [$desde, $hasta] = filtros_fecha();
    $w = 'p.fecha_pago BETWEEN ? AND ?'; $p = [$desde, $hasta];
    [$sw, $sp] = sede_scope('m.sede_id');
    $w .= $sw; $p = array_merge($p, $sp);
    if ($s = (int)input('sede')) { $w .= ' AND m.sede_id = ?'; $p[] = $s; }
    if ($uid = (int)input('usuario')) { $w .= ' AND p.registrado_por = ?'; $p[] = $uid; }
    if (($met = (string)input('metodo')) !== '') { $w .= ' AND p.metodo = ?'; $p[] = $met; }
    if ((string)input('anulados') !== '1') $w .= ' AND p.anulado = 0';
    return [$w, $p, $desde, $hasta];
}
const PAGOS_FROM = 'FROM pagos p JOIN cuotas c ON c.id = p.cuota_id JOIN matriculas m ON m.id = c.matricula_id JOIN estudiantes e ON e.id = m.estudiante_id
    JOIN cursos cu ON cu.id = m.curso_id JOIN sedes s ON s.id = m.sede_id LEFT JOIN usuarios u ON u.id = p.registrado_por LEFT JOIN usuarios ua ON ua.id = p.anulado_por';

function pagos_index(): void {
    require_perm('cobros.ver', 'reportes.exportar');
    [$w, $p, $desde, $hasta] = pagos_where();
    $pg = paginate((int)val('SELECT COUNT(*) ' . PAGOS_FROM . " WHERE $w", $p), 50);
    view('pagos', ['title' => 'Pagos registrados', 'desde' => $desde, 'hasta' => $hasta, 'pg' => $pg,
        'lista' => rows('SELECT p.*, c.concepto, e.id AS estudiante_id, e.nombre AS estudiante, e.cedula, cu.nombre AS curso, s.nombre AS sede, u.nombre AS usuario, ua.nombre AS anulado_por_nombre ' . PAGOS_FROM . " WHERE $w ORDER BY p.fecha_pago DESC, p.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p),
        'suma' => row('SELECT COALESCE(SUM(CASE WHEN p.anulado=0 THEN p.monto END),0) AS principal, COALESCE(SUM(CASE WHEN p.anulado=0 THEN p.interes END),0) AS interes, COUNT(*) AS cantidad ' . PAGOS_FROM . " WHERE $w", $p),
        'sedes' => rows('SELECT * FROM sedes ORDER BY nombre'), 'usuarios' => rows('SELECT id, nombre FROM usuarios ORDER BY nombre')]);
}

function cuotas_pendientes(int $estId): array {
    $l = rows("SELECT c.*, cu.nombre AS curso FROM cuotas c JOIN matriculas m ON m.id = c.matricula_id JOIN cursos cu ON cu.id = m.curso_id
               WHERE m.estudiante_id = ? AND c.estado = 'pendiente' AND m.estado <> 'retirada' OR (m.estudiante_id = ? AND c.estado = 'pendiente' AND c.pagado > 0)
               ORDER BY c.fecha_vencimiento, c.id", [$estId, $estId]);
    $out = [];
    foreach ($l as $c) $out[$c['id']] = enrich_cuota($c);
    return $out;
}

function pago_form(): void {
    require_perm('pagos.registrar');
    $estId = (int)input('estudiante');
    if (!$estId && ($cid = (int)input('cuota'))) $estId = (int)val('SELECT m.estudiante_id FROM cuotas c JOIN matriculas m ON m.id = c.matricula_id WHERE c.id = ?', [$cid]);
    $e = estudiante_visible($estId);
    view('pago_form', ['title' => 'Registrar pago', 'e' => $e, 'cuotas' => cuotas_pendientes($estId), 'sel' => (int)input('cuota')]);
}

function guardar_comprobante(array $f): array {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null, null];
    if ($f['error'] !== UPLOAD_ERR_OK) return [null, null, 'No se pudo subir el comprobante (código ' . $f['error'] . '). Revise que pese menos de 8 MB.'];
    if ($f['size'] > 8 * 1024 * 1024) return [null, null, 'El comprobante no puede pesar más de 8 MB.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/heic' => 'heic', 'application/pdf' => 'pdf'][$mime] ?? null;
    if (!$ext) return [null, null, 'Formato de comprobante no permitido. Use JPG, PNG, WEBP, HEIC o PDF.'];
    $dir = date('Y/m');
    if (!is_dir(STORAGE . "/comprobantes/$dir")) mkdir(STORAGE . "/comprobantes/$dir", 0750, true);
    $name = $dir . '/' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], STORAGE . '/comprobantes/' . $name)) return [null, null, 'No se pudo guardar el comprobante en el servidor.'];
    return [$name, mb_substr(basename((string)$f['name']), 0, 200), null];
}

function pago_store(): void {
    $u = require_perm('pagos.registrar');
    $estId = (int)input('estudiante_id');
    $e = estudiante_visible($estId);
    $pend = cuotas_pendientes($estId);
    $sel = array_map('intval', (array)($_POST['cuotas'] ?? []));
    $fecha = (string)input('fecha_pago');
    $metodo = (string)input('metodo');
    $err = [];
    if (!$sel) $err[] = 'Seleccione al menos una cuota.';
    if (!valid_date($fecha) || $fecha > date('Y-m-d')) $err[] = 'Fecha de pago inválida (no puede ser futura).';
    if (!in_array($metodo, metodos_pago(), true)) $err[] = 'Seleccione el método de pago.';
    $items = [];
    foreach ($sel as $cid) {
        if (!isset($pend[$cid])) { $err[] = 'Una de las cuotas ya no está pendiente.'; continue; }
        $monto = money_in($_POST['monto'][$cid] ?? 0);
        $int = money_in($_POST['interes'][$cid] ?? 0);
        if ($monto <= 0 || $monto > $pend[$cid]['saldo'] + 0.001) $err[] = "Monto inválido para {$pend[$cid]['concepto']} (saldo " . money($pend[$cid]['saldo']) . ').';
        if ($int < 0) $err[] = 'El interés no puede ser negativo.';
        $items[$cid] = [$monto, $int];
    }
    $obligatorio = setting('comprobante_obligatorio', '1') === '1' && $metodo !== 'Efectivo';
    $file = $_FILES['comprobante'] ?? ['error' => UPLOAD_ERR_NO_FILE];
    if (!$err && $obligatorio && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) $err[] = 'Adjunte el comprobante de pago.';
    if (!$err) { [$arch, $orig, $ferr] = guardar_comprobante($file); if ($ferr) $err[] = $ferr; }
    if ($err) { keep_old(); foreach (array_unique($err) as $x) flash('error', $x); redirect('pagos/nuevo', ['estudiante' => $estId]); }

    db()->beginTransaction();
    $total = 0;
    foreach ($items as $cid => [$monto, $int]) {
        q('INSERT INTO pagos (cuota_id, monto, interes, fecha_pago, metodo, referencia, comprobante_archivo, comprobante_nombre, observaciones, registrado_por) VALUES (?,?,?,?,?,?,?,?,?,?)',
          [$cid, $monto, $int, $fecha, $metodo, mb_substr((string)input('referencia'), 0, 120) ?: null, $arch, $orig, mb_substr((string)input('observaciones'), 0, 255) ?: null, $u['id']]);
        $pid = (int)db()->lastInsertId();
        recalcular_cuota($cid);
        $c = $pend[$cid];
        $cond = $c['interes'] > 0 && $int + 0.001 < $c['interes'] ? ' (interés calculado ' . money($c['interes']) . ', cobrado ' . money($int) . ')' : '';
        audit('crear', 'pago', $pid, "Registró pago de " . money($monto + $int) . " a {$c['concepto']} de {$e['nombre']} por $metodo$cond",
              null, ['cuota' => $c['concepto'], 'monto' => $monto, 'interes' => $int, 'interes_calculado' => $c['interes'], 'fecha_pago' => $fecha, 'metodo' => $metodo, 'referencia' => input('referencia'), 'comprobante' => $orig]);
        $total += $monto + $int;
    }
    q('INSERT INTO gestiones (estudiante_id, area, canal, resultado, nota, usuario_id) VALUES (?,?,?,?,?,?)',
      [$estId, 'cobro', 'Nota interna', 'Pagó', 'Pago registrado por ' . money($total) . " ($metodo" . (input('referencia') ? ', ref. ' . input('referencia') : '') . ').', $u['id']]);
    db()->commit();
    clear_old();
    flash('ok', 'Pago registrado por ' . money($total) . '.');
    redirect("estudiantes/$estId");
}

function pago_anular(int $id): void {
    $u = require_perm('pagos.anular');
    $p = row('SELECT p.*, c.concepto, m.estudiante_id FROM pagos p JOIN cuotas c ON c.id = p.cuota_id JOIN matriculas m ON m.id = c.matricula_id WHERE p.id = ?', [$id]) ?? abort(404);
    estudiante_visible((int)$p['estudiante_id']);
    $motivo = trim((string)input('motivo'));
    if ($p['anulado']) { flash('error', 'El pago ya estaba anulado.'); back(); }
    if (mb_strlen($motivo) < 5) { flash('error', 'Indique el motivo de la anulación.'); back(); }
    db()->beginTransaction();
    q('UPDATE pagos SET anulado = 1, anulado_por = ?, anulado_en = NOW(), motivo_anulacion = ? WHERE id = ?', [$u['id'], mb_substr($motivo, 0, 255), $id]);
    recalcular_cuota((int)$p['cuota_id']);
    audit('anular', 'pago', $id, 'Anuló pago de ' . money($p['monto'] + $p['interes']) . " ({$p['concepto']}). Motivo: $motivo", ['anulado' => 0], ['anulado' => 1, 'motivo' => $motivo]);
    db()->commit();
    flash('ok', 'Pago anulado. La cuota vuelve a quedar pendiente.');
    back('estudiantes/' . $p['estudiante_id']);
}

function comprobante_ver(int $id): void {
    require_perm('cobros.ver', 'estudiantes.ver');
    $p = row('SELECT p.*, m.estudiante_id FROM pagos p JOIN cuotas c ON c.id = p.cuota_id JOIN matriculas m ON m.id = c.matricula_id WHERE p.id = ?', [$id]) ?? abort(404);
    estudiante_visible((int)$p['estudiante_id']);
    $path = realpath(STORAGE . '/comprobantes/' . $p['comprobante_archivo']);
    if (!$p['comprobante_archivo'] || !$path || !str_starts_with($path, realpath(STORAGE . '/comprobantes'))) abort(404, 'Comprobante no encontrado');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    header('Content-Type: ' . $mime);
    header('Content-Disposition: inline; filename="comprobante_' . $id . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=600');
    readfile($path);
}
