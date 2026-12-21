<?php
declare(strict_types=1);

/** Días de atraso de una cuota (0 si no está vencida). */
function dias_atraso(string $vencimiento, ?string $hoy = null): int {
    $h = new DateTime($hoy ?? date('Y-m-d'));
    $v = new DateTime($vencimiento);
    return $v < $h ? (int)$v->diff($h)->days : 0;
}

/**
 * Interés moratorio diario: tasa mensual (%) ÷ 30 por cada día de atraso sobre el saldo,
 * solo si el atraso supera los días de gracia. Los días se cuentan desde que termina la
 * gracia (mora_interes_desde = 'gracia', por defecto) o desde el vencimiento ('vencimiento').
 */
function interes_mora(float $saldo, int $dias): float {
    $gracia = (int)setting('mora_dias_gracia', '0');
    $tasa = (float)setting('mora_tasa_mensual', '0');
    if ($saldo <= 0 || $dias <= $gracia || $tasa <= 0) return 0.0;
    $cobrables = setting('mora_interes_desde', 'gracia') === 'vencimiento' ? $dias : $dias - $gracia;
    return round($saldo * ($tasa / 100) / 30 * $cobrables, 2);
}

/** Modalidades de los cursos. */
function modalidades(): array { return ['presencial' => 'Presencial', 'virtual_asincronico' => 'Virtual asincrónico', 'virtual_sincronico' => 'Virtual sincrónico', 'mixto' => 'Mixto']; }
function modalidad_label(?string $k): string { return $k ? (modalidades()[$k] ?? ucfirst($k)) : ''; }

/** Condición de la matrícula (cómo se financia). */
function condiciones_matricula(): array { return ['REGULAR', 'BECADO', 'IMAS', 'JUDESUR', 'EMPLÉATE', 'MEP', 'INA', 'N/A']; }

/** Frecuencias de cobro de las mensualidades. */
function frecuencias(): array { return ['mensual' => 'Mismo día de cada mes', 'cada4' => 'Cada 4 semanas']; }

/** Primer cobro de una admisión cada 4 semanas: la fecha de la serie (inicio + 28·k) en o después de $desde. */
function primer_cobro_cada4(string $inicio, string $desde): string {
    $d = new DateTime($inicio); $h = new DateTime($desde);
    while ($d < $h) $d->modify('+28 day');
    return $d->format('Y-m-d');
}

/** Enriquecer filas de cuotas con saldo, días de atraso e interés. */
function enrich_cuota(array $c): array {
    $c['saldo'] = round((float)$c['monto'] - (float)$c['pagado'], 2);
    $c['dias'] = $c['estado'] === 'pendiente' ? dias_atraso($c['fecha_vencimiento']) : 0;
    $c['interes'] = $c['estado'] === 'pendiente' ? interes_mora($c['saldo'], $c['dias']) : 0.0;
    return $c;
}

/** Número de cuota reservado para el pago de certificados (va al final del plan). */
const CUOTA_CERTIFICADO = 999;

/** Genera la cuota de matrícula y las mensualidades de una matrícula. */
function generar_cuotas(int $matriculaId, array $m): void {
    $netoMat = max(0, (float)$m['monto_matricula'] - (float)$m['descuento_matricula']);
    if ($netoMat > 0) {
        q('INSERT INTO cuotas (matricula_id, numero, concepto, fecha_vencimiento, monto, estado) VALUES (?,?,?,?,?,?)',
          [$matriculaId, 0, 'Matrícula', $m['fecha_matricula'], $netoMat, 'pendiente']);
    }
    $netoMes = max(0, (float)$m['mensualidad'] - (float)$m['descuento_mensualidad']);
    $first = new DateTime($m['primer_vencimiento']);
    $day = (int)$first->format('d');
    $cada4 = ($m['frecuencia'] ?? 'mensual') === 'cada4';
    $ultima = $m['fecha_matricula'];
    for ($i = 1; $i <= (int)$m['cantidad_cuotas']; $i++) {
        if ($cada4) {
            $d = (clone $first)->modify('+' . (28 * ($i - 1)) . ' day');
        } else {
            $d = (clone $first)->modify('first day of this month')->modify('+' . ($i - 1) . ' month');
            $last = (int)$d->format('t');
            $d->setDate((int)$d->format('Y'), (int)$d->format('m'), min($day, $last));
        }
        q('INSERT INTO cuotas (matricula_id, numero, concepto, fecha_vencimiento, monto, estado) VALUES (?,?,?,?,?,?)',
          [$matriculaId, $i, 'Mensualidad ' . $i, $d->format('Y-m-d'), $netoMes, $netoMes > 0 ? 'pendiente' : 'pagada']);
        $ultima = $d->format('Y-m-d');
    }
    // Pago de certificados: vence junto con la última mensualidad
    if ((float)($m['monto_certificado'] ?? 0) > 0) {
        q('INSERT INTO cuotas (matricula_id, numero, concepto, fecha_vencimiento, monto, estado) VALUES (?,?,?,?,?,?)',
          [$matriculaId, CUOTA_CERTIFICADO, 'Pago de certificados', $ultima, (float)$m['monto_certificado'], 'pendiente']);
    }
}

/** Montos que generará una matrícula, por número de cuota (0 = matrícula). */
function plan_cuotas(array $m): array {
    $p = [];
    $netoMat = max(0, (float)$m['monto_matricula'] - (float)$m['descuento_matricula']);
    if ($netoMat > 0) $p[0] = $netoMat;
    $netoMes = max(0, (float)$m['mensualidad'] - (float)$m['descuento_mensualidad']);
    if ($netoMes > 0) for ($i = 1; $i <= (int)$m['cantidad_cuotas']; $i++) $p[$i] = $netoMes;
    if ((float)($m['monto_certificado'] ?? 0) > 0) $p[CUOTA_CERTIFICADO] = (float)$m['monto_certificado'];
    return $p;
}

/** Recalcula lo pagado y el estado de una cuota según sus pagos vigentes. */
function recalcular_cuota(int $cuotaId): void {
    $pagado = (float)val('SELECT COALESCE(SUM(monto),0) FROM pagos WHERE cuota_id = ? AND anulado = 0', [$cuotaId]);
    $c = row('SELECT * FROM cuotas WHERE id = ?', [$cuotaId]);
    if (!$c || $c['estado'] === 'anulada') return;
    $estado = $pagado + 0.001 >= (float)$c['monto'] ? 'pagada' : 'pendiente';
    q('UPDATE cuotas SET pagado = ?, estado = ?, pagada_en = ? WHERE id = ?',
      [$pagado, $estado, $estado === 'pagada' ? ($c['pagada_en'] ?? date('Y-m-d H:i:s')) : null, $cuotaId]);
}

/**
 * Morosidad: cuotas pendientes vencidas agrupadas por estudiante.
 * Devuelve [filas, totales].
 */
function morosidad(array $f = []): array {
    [$sw, $sp] = sede_scope('m.sede_id');
    $where = "c.estado = 'pendiente' AND c.fecha_vencimiento < CURDATE() AND m.estado = 'activa'" . $sw;
    $p = $sp;
    if (!empty($f['sede'])) { $where .= ' AND m.sede_id = ?'; $p[] = (int)$f['sede']; }
    if (!empty($f['curso'])) { $where .= ' AND m.curso_id = ?'; $p[] = (int)$f['curso']; }
    if (!empty($f['buscar'])) { $where .= ' AND (e.nombre LIKE ? OR e.cedula LIKE ?)'; $p[] = '%' . $f['buscar'] . '%'; $p[] = '%' . $f['buscar'] . '%'; }
    $cuotas = rows("SELECT c.*, m.estudiante_id, m.sede_id, cu.nombre AS curso, s.nombre AS sede,
                    e.nombre, e.cedula, e.telefono1, e.telefono2, e.email
                    FROM cuotas c JOIN matriculas m ON m.id = c.matricula_id
                    JOIN estudiantes e ON e.id = m.estudiante_id
                    JOIN cursos cu ON cu.id = m.curso_id JOIN sedes s ON s.id = m.sede_id
                    WHERE $where ORDER BY c.fecha_vencimiento", $p);
    $by = [];
    foreach ($cuotas as $c) {
        $c = enrich_cuota($c);
        $id = $c['estudiante_id'];
        if (!isset($by[$id])) {
            $by[$id] = ['estudiante_id' => $id, 'nombre' => $c['nombre'], 'cedula' => $c['cedula'], 'telefono1' => $c['telefono1'],
                'telefono2' => $c['telefono2'], 'email' => $c['email'], 'curso' => $c['curso'], 'sede' => $c['sede'],
                'cuotas' => 0, 'dias' => 0, 'saldo' => 0.0, 'interes' => 0.0, 'mas_antigua' => $c['fecha_vencimiento'], 'detalle' => []];
        }
        $by[$id]['cuotas']++;
        $by[$id]['dias'] = max($by[$id]['dias'], $c['dias']);
        $by[$id]['saldo'] += $c['saldo'];
        $by[$id]['interes'] += $c['interes'];
        $by[$id]['detalle'][] = $c;
        if (!str_contains($by[$id]['curso'], $c['curso'])) $by[$id]['curso'] .= ', ' . $c['curso'];
    }
    if (!empty($f['dias_min'])) $by = array_filter($by, fn($r) => $r['dias'] >= (int)$f['dias_min']);
    // Última gestión de cobro de cada estudiante
    if ($by) {
        $ids = array_keys($by);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $ult = rows("SELECT g.estudiante_id, g.created_at, g.canal, g.resultado, g.nota, COALESCE(u.nombre, 'Automático') AS usuario FROM gestiones g
                     LEFT JOIN usuarios u ON u.id = g.usuario_id
                     WHERE g.id IN (SELECT MAX(id) FROM gestiones WHERE area = 'cobro' AND estudiante_id IN ($in) GROUP BY estudiante_id)", $ids);
        foreach ($ult as $g) $by[$g['estudiante_id']]['ultima'] = $g;
    }
    foreach ($by as &$r) { $r['saldo'] = round($r['saldo'], 2); $r['interes'] = round($r['interes'], 2); $r['total'] = round($r['saldo'] + $r['interes'], 2); }
    unset($r);
    usort($by, fn($a, $b) => $b['dias'] <=> $a['dias']);
    $tot = ['estudiantes' => count($by), 'cuotas' => array_sum(array_column($by, 'cuotas')),
            'saldo' => round(array_sum(array_column($by, 'saldo')), 2), 'interes' => round(array_sum(array_column($by, 'interes')), 2)];
    $tot['total'] = round($tot['saldo'] + $tot['interes'], 2);
    return [$by, $tot];
}

/** Reemplaza {variables} en una plantilla. */
function plantilla(string $tpl, array $vars): string {
    $vars['institucion'] = $vars['institucion'] ?? setting('institucion_nombre', 'INETEC');
    return preg_replace_callback('/\{(\w+)\}/', fn($m) => array_key_exists($m[1], $vars) ? (string)$vars[$m[1]] : $m[0], $tpl);
}
