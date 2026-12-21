<?php
declare(strict_types=1);

function reportes_disponibles(): array {
    $r = [];
    if (can('cobros.ver') || can('reportes.exportar')) $r['morosidad'] = ['Morosidad actual', 'Estudiantes con cuotas vencidas, días de atraso, interés y última gestión. No usa fechas.'];
    if (can('reportes.exportar')) {
        $r['pagos'] = ['Pagos recibidos', 'Todos los pagos del periodo, con método, referencia y quién lo registró.'];
        $r['matriculas'] = ['Matrículas', 'Matrículas del periodo con montos, descuentos, curso, modalidad y sede.'];
        $r['prospectos'] = ['Prospectos', 'Personas interesadas sin matrícula: contacto, curso de interés (incluye cursos que no ofrecemos), origen y estado.'];
        $r['estudiantes'] = ['Estudiantes (base completa)', 'Datos de contacto y dirección de todos los estudiantes. No usa fechas.'];
        $r['por_vencer'] = ['Cuotas por cobrar', 'Cuotas pendientes con vencimiento dentro del periodo.'];
        $r['gestiones'] = ['Gestiones', 'Bitácora de gestiones de matrícula y cobro por empleado.'];
        $r['correos'] = ['Correos enviados', 'Recordatorios y avisos de cobro enviados, con su estado.'];
    }
    if (can('auditoria.ver')) $r['auditoria'] = ['Auditoría', 'Quién hizo qué: matrículas, pagos, ediciones, anulaciones e ingresos.'];
    return $r;
}

function reportes_index(): void {
    require_perm('reportes.exportar', 'cobros.ver');
    [$desde, $hasta] = filtros_fecha();
    view('reportes', ['title' => 'Reportes', 'reportes' => reportes_disponibles(), 'desde' => $desde, 'hasta' => $hasta, 'sedes' => rows('SELECT * FROM sedes ORDER BY nombre')]);
}

function reportes_exportar(): void {
    require_perm('reportes.exportar', 'cobros.ver');
    $tipo = (string)input('tipo');
    $disp = reportes_disponibles();
    if (!isset($disp[$tipo])) abort(403, 'No tiene permiso para este reporte.');
    [$desde, $hasta] = filtros_fecha();
    $sede = (int)input('sede');
    [$sw, $sp] = sede_scope('m.sede_id');
    if ($sede) { $sw .= ' AND m.sede_id = ?'; $sp[] = $sede; }
    $rango = [$desde, $hasta];
    $sheets = [];
    switch ($tipo) {
        case 'morosidad':
            [$lista, $tot] = morosidad(['sede' => $sede]);
            $rows = []; $det = [];
            foreach ($lista as $r) {
                $rows[] = [$r['nombre'], $r['cedula'], $r['telefono1'], $r['telefono2'], $r['email'], $r['curso'], $r['sede'], $r['cuotas'], $r['dias'], $r['saldo'], $r['interes'], $r['total'],
                    isset($r['ultima']) ? fdatetime($r['ultima']['created_at']) : '', isset($r['ultima']) ? ($r['ultima']['usuario'] . ': ' . $r['ultima']['nota']) : 'Sin gestiones'];
                foreach ($r['detalle'] as $c) $det[] = [$r['nombre'], $r['cedula'], $c['concepto'], $c['curso'], fdate($c['fecha_vencimiento']), $c['dias'], (float)$c['monto'], (float)$c['pagado'], $c['saldo'], $c['interes']];
            }
            $rows[] = ['TOTAL', '', '', '', '', '', '', $tot['cuotas'], '', $tot['saldo'], $tot['interes'], $tot['total'], '', ''];
            $sheets['Morosidad'] = ['headers' => ['Estudiante','Cédula','Teléfono 1','Teléfono 2','Correo','Curso','Sede','Cuotas vencidas','Días atraso','Saldo','Interés moratorio','Total','Última gestión','Detalle última gestión'], 'rows' => $rows, 'money' => [9, 10, 11]];
            $sheets['Detalle cuotas'] = ['headers' => ['Estudiante','Cédula','Cuota','Curso','Vencimiento','Días atraso','Monto','Pagado','Saldo','Interés'], 'rows' => $det, 'money' => [6, 7, 8, 9]];
            break;
        case 'pagos':
            $l = rows('SELECT p.*, c.concepto, e.nombre AS estudiante, e.cedula, cu.nombre AS curso, s.nombre AS sede, u.nombre AS usuario, ua.nombre AS anulado_por_nombre ' . PAGOS_FROM . " WHERE p.fecha_pago BETWEEN ? AND ? $sw ORDER BY p.fecha_pago, p.id", array_merge($rango, $sp));
            $sheets['Pagos'] = ['headers' => ['# Pago','Fecha pago','Estudiante','Cédula','Curso','Sede','Concepto','Monto','Interés','Total','Método','Referencia','Comprobante','Registrado por','Registrado el','Estado','Motivo anulación'], 'money' => [7, 8, 9],
                'rows' => array_map(fn($p) => [(int)$p['id'], fdate($p['fecha_pago']), $p['estudiante'], $p['cedula'], $p['curso'], $p['sede'], $p['concepto'], (float)$p['monto'], (float)$p['interes'], (float)$p['monto'] + (float)$p['interes'],
                    $p['metodo'], $p['referencia'], $p['comprobante_archivo'] ? 'Sí' : 'No', $p['usuario'], fdatetime($p['created_at']), $p['anulado'] ? 'ANULADO por ' . $p['anulado_por_nombre'] : 'Vigente', $p['motivo_anulacion']], $l)];
            break;
        case 'matriculas':
            $l = rows("SELECT m.*, e.nombre, e.cedula, e.telefono1, e.email, cu.nombre AS curso, s.nombre AS sede, u.nombre AS usuario, a.nombre AS admision FROM matriculas m JOIN estudiantes e ON e.id = m.estudiante_id JOIN cursos cu ON cu.id = m.curso_id JOIN sedes s ON s.id = m.sede_id LEFT JOIN admisiones a ON a.id = m.admision_id LEFT JOIN usuarios u ON u.id = m.created_by WHERE m.fecha_matricula BETWEEN ? AND ? $sw ORDER BY m.fecha_matricula", array_merge($rango, $sp));
            $sheets['Matrículas'] = ['headers' => ['# Matrícula','Fecha','Estudiante','Cédula','Teléfono','Correo','Curso','Modalidad','Sede','Matrícula','Desc. matrícula','Mensualidad','Desc. mensualidad','Mensualidad neta','Cuotas','Primer vencimiento','Admisión','Estado','Matriculado por','Condición','Frecuencia de cobro','Rifa','Referido por','Pago de certificados'], 'money' => [9, 10, 11, 12, 13],
                'rows' => array_map(fn($m) => [(int)$m['id'], fdate($m['fecha_matricula']), $m['nombre'], $m['cedula'], $m['telefono1'], $m['email'], $m['curso'], modalidad_label($m['modalidad']), $m['sede'], (float)$m['monto_matricula'], (float)$m['descuento_matricula'], (float)$m['mensualidad'], (float)$m['descuento_mensualidad'], (float)$m['mensualidad'] - (float)$m['descuento_mensualidad'], (int)$m['cantidad_cuotas'], fdate($m['primer_vencimiento']), $m['admision'], ucfirst($m['estado']), $m['usuario'], $m['condicion'], frecuencias()[$m['frecuencia']] ?? '', $m['rifa'] ? 'Sí' : 'No', $m['referido_por'], (float)$m['monto_certificado']], $l)];
            break;
        case 'prospectos':
            $l = rows("SELECT e.*, cu.nombre AS curso, s.nombre AS sede, u.nombre AS usuario,
                (SELECT MAX(g.created_at) FROM gestiones g WHERE g.estudiante_id = e.id) AS ultima,
                (SELECT g.nota FROM gestiones g WHERE g.estudiante_id = e.id ORDER BY g.id DESC LIMIT 1) AS ultima_nota
                FROM estudiantes e LEFT JOIN cursos cu ON cu.id = e.curso_interes_id LEFT JOIN sedes s ON s.id = e.sede_interes_id LEFT JOIN usuarios u ON u.id = e.created_by
                WHERE NOT EXISTS (SELECT 1 FROM matriculas m WHERE m.estudiante_id = e.id) ORDER BY e.created_at DESC");
            $est = prospecto_estados();
            $sheets['Prospectos'] = ['headers' => ['Nombre','Cédula','Teléfono 1','Teléfono 2','Correo','Curso de interés','Curso no disponible','Modalidad','Sede','Origen','Condición','Estado','Próximo seguimiento','Último comentario','Última gestión','Provincia','Cantón','Registrado','Registrado por'],
                'rows' => array_map(fn($e) => [$e['nombre'], $e['cedula'], $e['telefono1'], $e['telefono2'], $e['email'], $e['curso'], $e['curso_interes_texto'], modalidad_label($e['modalidad_interes']), $e['sede'], $e['origen'], $e['prospecto_condicion'],
                    $est[$e['prospecto_estado'] ?? 'nuevo'][0] ?? '', fdate($e['proximo_contacto']), $e['ultima_nota'], fdatetime($e['ultima']), $e['provincia'], $e['canton'], fdatetime($e['created_at']), $e['usuario']], $l)];
            break;
        case 'estudiantes':
            $l = rows("SELECT e.*, GROUP_CONCAT(DISTINCT cu.nombre SEPARATOR ', ') AS cursos, GROUP_CONCAT(DISTINCT s.nombre SEPARATOR ', ') AS sedes FROM estudiantes e LEFT JOIN matriculas m ON m.estudiante_id = e.id LEFT JOIN cursos cu ON cu.id = m.curso_id LEFT JOIN sedes s ON s.id = m.sede_id WHERE 1=1 $sw GROUP BY e.id ORDER BY e.nombre", $sp);
            $sheets['Estudiantes'] = ['headers' => ['Nombre','Cédula','Fecha nacimiento','Correo','Teléfono 1','Teléfono 2','Provincia','Cantón','Distrito','Dirección exacta','Cursos','Sedes','Registrado'],
                'rows' => array_map(fn($e) => [$e['nombre'], $e['cedula'], fdate($e['fecha_nacimiento']), $e['email'], $e['telefono1'], $e['telefono2'], $e['provincia'], $e['canton'], $e['distrito'], $e['direccion'], $e['cursos'], $e['sedes'], fdatetime($e['created_at'])], $l)];
            break;
        case 'por_vencer':
            $l = rows("SELECT c.*, e.nombre, e.cedula, e.telefono1, e.email, cu.nombre AS curso, s.nombre AS sede FROM cuotas c JOIN matriculas m ON m.id = c.matricula_id JOIN estudiantes e ON e.id = m.estudiante_id JOIN cursos cu ON cu.id = m.curso_id JOIN sedes s ON s.id = m.sede_id WHERE c.estado = 'pendiente' AND m.estado = 'activa' AND c.fecha_vencimiento BETWEEN ? AND ? $sw ORDER BY c.fecha_vencimiento", array_merge($rango, $sp));
            $sheets['Cuotas por cobrar'] = ['headers' => ['Vencimiento','Estudiante','Cédula','Teléfono','Correo','Curso','Sede','Cuota','Monto','Pagado','Saldo','Días atraso','Interés'], 'money' => [8, 9, 10, 12],
                'rows' => array_map(function ($c) { $c = enrich_cuota($c); return [fdate($c['fecha_vencimiento']), $c['nombre'], $c['cedula'], $c['telefono1'], $c['email'], $c['curso'], $c['sede'], $c['concepto'], (float)$c['monto'], (float)$c['pagado'], $c['saldo'], $c['dias'], $c['interes']]; }, $l)];
            break;
        case 'gestiones':
            $l = rows("SELECT g.*, e.nombre AS estudiante, e.cedula, u.nombre AS usuario FROM gestiones g JOIN estudiantes e ON e.id = g.estudiante_id LEFT JOIN usuarios u ON u.id = g.usuario_id LEFT JOIN matriculas m ON m.id = (SELECT MAX(id) FROM matriculas WHERE estudiante_id = g.estudiante_id) WHERE DATE(g.created_at) BETWEEN ? AND ? $sw ORDER BY g.id", array_merge($rango, $sp));
            $sheets['Gestiones'] = ['headers' => ['Fecha y hora','Empleado','Área','Estudiante','Cédula','Canal','Resultado','Nota'],
                'rows' => array_map(fn($g) => [fdatetime($g['created_at']), $g['usuario'] ?? 'Sistema', $g['area'] === 'cobro' ? 'Cobro' : 'Matrícula', $g['estudiante'], $g['cedula'], $g['canal'], $g['resultado'], $g['nota']], $l)];
            break;
        case 'correos':
            $l = rows('SELECT c.*, e.nombre AS estudiante, u.nombre AS usuario FROM correos c LEFT JOIN estudiantes e ON e.id = c.estudiante_id LEFT JOIN usuarios u ON u.id = c.usuario_id WHERE DATE(c.created_at) BETWEEN ? AND ? ORDER BY c.id', $rango);
            $sheets['Correos'] = ['headers' => ['Fecha y hora','Tipo','Estudiante','Destinatario','Asunto','Estado','Error','Enviado por'],
                'rows' => array_map(fn($c) => [fdatetime($c['created_at']), $c['tipo'], $c['estudiante'], $c['destinatario'], $c['asunto'], $c['estado'], $c['error'], $c['usuario'] ?? 'Automático'], $l)];
            break;
        case 'auditoria':
            $l = rows('SELECT * FROM auditoria WHERE DATE(created_at) BETWEEN ? AND ? ORDER BY id', $rango);
            $sheets['Auditoría'] = ['headers' => ['Fecha y hora','Usuario','Acción','Entidad','ID','Descripción','Cambios','IP'],
                'rows' => array_map(fn($a) => [fdatetime($a['created_at']), $a['usuario_nombre'], $a['accion'], $a['entidad'], $a['entidad_id'], $a['descripcion'], $a['cambios'], $a['ip']], $l)];
            break;
    }
    audit('exportar', 'reporte', null, "Exportó el reporte \"{$disp[$tipo][0]}\"" . (in_array($tipo, ['morosidad', 'estudiantes', 'prospectos'], true) ? '' : " del " . fdate($desde) . " al " . fdate($hasta)));
    xlsx_download('INETEC_' . $tipo . '_' . date('Ymd_His') . '.xlsx', $sheets);
}
