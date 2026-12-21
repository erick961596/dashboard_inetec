<?php
declare(strict_types=1);

function prospecto_estados(): array {
    return ['nuevo' => ['Nuevo', 'amber'], 'contactado' => ['Contactado', ''], 'interesado' => ['Interesado', 'green'],
            'no_interesado' => ['No interesado', 'gray'], 'matriculado' => ['Matriculado', 'green']];
}
function origenes(): array {
    return ['Facebook', 'Instagram', 'TikTok', 'WhatsApp', 'Referido', 'Visita a la sede', 'Llamada', 'Página web', 'Feria o evento', 'Otro'];
}

function leer_interes(): array {
    $mod = (string)input('modalidad_interes');
    $prox = (string)input('proximo_contacto');
    $est = (string)input('prospecto_estado');
    return [
        'curso_interes_id' => (int)input('curso_interes_id') ?: null,
        'curso_interes_texto' => input('curso_interes_id') === 'otro' && trim((string)input('curso_interes_texto')) !== '' ? mb_substr(trim((string)input('curso_interes_texto')), 0, 150) : null,
        'sede_interes_id' => (int)input('sede_interes_id') ?: null,
        'modalidad_interes' => in_array($mod, ['presencial', 'virtual'], true) ? $mod : null,
        'origen' => in_array(input('origen'), origenes(), true) ? (string)input('origen') : null,
        'proximo_contacto' => valid_date($prox) ? $prox : null,
        'prospecto_estado' => isset(prospecto_estados()[$est]) && $est !== 'matriculado' ? $est : 'nuevo',
    ];
}

/** Guarda un prospecto (persona interesada, sin matrícula). Lo llama el wizard con tipo=prospecto. */
function prospecto_store(array $u): void {
    $d = leer_estudiante();
    $err = validar_estudiante($d, 0, false);
    $err = array_values(array_filter($err, fn($x) => !str_contains($x, 'teléfono')));
    if (!$d['telefono1'] && !$d['email']) $err[] = 'Indique al menos un teléfono o correo para contactar al prospecto.';
    if ($err) { keep_old(); foreach ($err as $x) flash('error', $x); redirect('matricula/nueva', ['tipo' => 'prospecto']); }
    $i = leer_interes();
    db()->beginTransaction();
    $cols = array_merge(CAMPOS_ESTUDIANTE, array_keys($i));
    q('INSERT INTO estudiantes (' . implode(',', $cols) . ', created_by) VALUES (' . str_repeat('?,', count($cols)) . '?)', array_merge(array_values($d), array_values($i), [$u['id']]));
    $id = (int)db()->lastInsertId();
    $curso = $i['curso_interes_id'] ? val('SELECT nombre FROM cursos WHERE id = ?', [$i['curso_interes_id']]) : $i['curso_interes_texto'];
    audit('crear', 'prospecto', $id, 'Registró al prospecto ' . $d['nombre'] . ($curso ? " (interesado en $curso)" : ''), null, $d + $i);
    $nota = trim((string)input('gestion_nota'));
    if ($nota !== '') q('INSERT INTO gestiones (estudiante_id, area, canal, resultado, nota, usuario_id) VALUES (?,?,?,?,?,?)', [$id, 'matricula', input('gestion_canal') ?: 'Llamada', 'Solicita información', $nota, $u['id']]);
    db()->commit();
    clear_old();
    flash('ok', 'Prospecto guardado. Lo encuentra en Prospectos para darle seguimiento.');
    redirect('estudiantes/' . $id);
}

function prospectos_index(): void {
    require_perm('prospectos.ver');
    $w = "NOT EXISTS (SELECT 1 FROM matriculas m WHERE m.estudiante_id = e.id)"; $p = [];
    $u = current_user();
    if ($u['sede_id']) { $w .= ' AND (e.sede_interes_id = ? OR e.sede_interes_id IS NULL)'; $p[] = (int)$u['sede_id']; }
    $estado = (string)input('estado', 'abiertos');
    if ($estado === 'abiertos') $w .= " AND COALESCE(e.prospecto_estado, 'nuevo') IN ('nuevo','contactado','interesado')";
    elseif (isset(prospecto_estados()[$estado])) { $w .= ' AND COALESCE(e.prospecto_estado, \'nuevo\') = ?'; $p[] = $estado; }
    if (input('curso') === 'otro') $w .= ' AND e.curso_interes_texto IS NOT NULL';
    elseif ($c = (int)input('curso')) { $w .= ' AND e.curso_interes_id = ?'; $p[] = $c; }
    if (($o = (string)input('origen')) !== '') { $w .= ' AND e.origen = ?'; $p[] = $o; }
    if (input('hoy') === '1') $w .= ' AND e.proximo_contacto IS NOT NULL AND e.proximo_contacto <= CURDATE()';
    if (($b = (string)input('buscar')) !== '') { $w .= ' AND (e.nombre LIKE ? OR e.cedula LIKE ? OR e.telefono1 LIKE ? OR e.email LIKE ?)'; array_push($p, "%$b%", "%$b%", "%$b%", "%$b%"); }
    $pg = paginate((int)val("SELECT COUNT(*) FROM estudiantes e WHERE $w", $p), 30);
    $lista = rows("SELECT e.*, cu.nombre AS curso_interes, s.nombre AS sede_interes, u.nombre AS creado_por,
        (SELECT g.created_at FROM gestiones g WHERE g.estudiante_id = e.id ORDER BY g.id DESC LIMIT 1) AS ultima_gestion,
        (SELECT g.nota FROM gestiones g WHERE g.estudiante_id = e.id ORDER BY g.id DESC LIMIT 1) AS ultima_nota
        FROM estudiantes e LEFT JOIN cursos cu ON cu.id = e.curso_interes_id LEFT JOIN sedes s ON s.id = e.sede_interes_id LEFT JOIN usuarios u ON u.id = e.created_by
        WHERE $w ORDER BY (e.proximo_contacto IS NULL), e.proximo_contacto, e.created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
    $resumen = rows("SELECT COALESCE(prospecto_estado, 'nuevo') AS estado, COUNT(*) AS n FROM estudiantes e WHERE NOT EXISTS (SELECT 1 FROM matriculas m WHERE m.estudiante_id = e.id) GROUP BY COALESCE(prospecto_estado, 'nuevo')");
    $pendHoy = (int)val("SELECT COUNT(*) FROM estudiantes e WHERE NOT EXISTS (SELECT 1 FROM matriculas m WHERE m.estudiante_id = e.id) AND COALESCE(e.prospecto_estado,'nuevo') IN ('nuevo','contactado','interesado') AND e.proximo_contacto <= CURDATE()");
    $convertidos = (int)val("SELECT COUNT(*) FROM estudiantes WHERE prospecto_estado = 'matriculado' AND updated_at >= ? ", [date('Y-m-01')]);
    view('prospectos', ['title' => 'Prospectos', 'lista' => $lista, 'pg' => $pg, 'estado' => $estado, 'resumen' => array_column($resumen, 'n', 'estado'),
        'pendHoy' => $pendHoy, 'cursos' => rows('SELECT id, nombre FROM cursos WHERE activo = 1 ORDER BY nombre')]);
}

function prospecto_update(int $id): void {
    $u = require_perm('prospectos.ver');
    $antes = estudiante_visible($id);
    $i = leer_interes();
    if (input('prospecto_estado') === '') $i['prospecto_estado'] = $antes['prospecto_estado'] ?? 'nuevo';
    $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($i)));
    q("UPDATE estudiantes SET $set, updated_at = NOW() WHERE id = ?", array_merge(array_values($i), [$id]));
    audit('editar', 'prospecto', $id, 'Actualizó el seguimiento del prospecto ' . $antes['nombre'], array_intersect_key($antes, $i), $i);
    $nota = trim((string)input('nota'));
    if ($nota !== '') q('INSERT INTO gestiones (estudiante_id, area, canal, resultado, nota, usuario_id) VALUES (?,?,?,?,?,?)', [$id, 'matricula', in_array(input('canal'), canales_gestion(), true) ? input('canal') : 'Llamada', null, $nota, $u['id']]);
    flash('ok', 'Seguimiento actualizado.');
    back("estudiantes/$id");
}
