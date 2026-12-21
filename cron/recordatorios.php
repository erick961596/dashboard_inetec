<?php
/**
 * Tarea programada diaria (cron de cPanel). Envía:
 *  1. Recordatorios N días antes del vencimiento de cada cuota.
 *  1b. Aviso el mismo día del vencimiento (con días de gracia y tasa de interés).
 *  2. Avisos de cobro a estudiantes con atraso (cada X días).
 *  3. Resumen diario de morosidad al correo del dueño (opcional).
 *
 * cPanel > Cron Jobs, una vez al día (ej. 7:00 am):
 *   /usr/local/bin/php /home/USUARIO/public_html/cron/recordatorios.php
 * Alternativa si no hay PHP CLI:
 *   wget -q -O /dev/null "https://SU-DOMINIO/tarea-diaria?key=CRON_KEY"
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
migrar();

if (PHP_SAPI !== 'cli') {
    $key = (string)($_GET['key'] ?? '');
    if (!cfg('cron_key') || cfg('cron_key') === 'CAMBIAR_POR_UNA_CLAVE_LARGA' || !hash_equals((string)cfg('cron_key'), $key)) { http_response_code(403); exit('Prohibido'); }
    header('Content-Type: text/plain; charset=utf-8');
}
set_time_limit(300);

$log = [];
$out = function (string $m) use (&$log) { $log[] = $m; echo $m, PHP_EOL; };
$enviados = 0; $errores = 0;

$gestion = function (int $estId, string $nota, string $resultado) {
    q('INSERT INTO gestiones (estudiante_id, area, canal, resultado, nota, usuario_id) VALUES (?,?,?,?,?,NULL)', [$estId, 'cobro', 'Correo', $resultado, $nota]);
};

// Datos de la cuota para las plantillas
$sqlCuotas = "SELECT c.*, e.id AS estudiante_id, e.nombre, e.email, cu.nombre AS curso, m.modalidad FROM cuotas c
    JOIN matriculas m ON m.id = c.matricula_id JOIN estudiantes e ON e.id = m.estudiante_id JOIN cursos cu ON cu.id = m.curso_id
    WHERE c.estado = 'pendiente' AND m.estado = 'activa' AND e.email IS NOT NULL AND e.email <> ''";
$varsCuota = fn(array $c) => ['nombre' => $c['nombre'], 'curso' => $c['curso'], 'modalidad' => mb_strtolower(modalidad_label($c['modalidad'])), 'concepto' => mb_strtolower($c['concepto']),
    'monto' => money((float)$c['monto'] - (float)$c['pagado']), 'vencimiento' => fdate($c['fecha_vencimiento']),
    'gracia' => (int)setting('mora_dias_gracia', '0'), 'tasa' => rtrim(rtrim(number_format((float)setting('mora_tasa_mensual', '0'), 2, '.', ''), '0'), '.')];

// 1. Recordatorios previos al vencimiento (una vez por cuota; si el cron falló un día, sale al siguiente)
$dias = (int)setting('recordatorio_dias_antes', '3');
if ($dias > 0) {
    $cuotas = rows("$sqlCuotas AND c.fecha_vencimiento BETWEEN (CURDATE() + INTERVAL 1 DAY) AND (CURDATE() + INTERVAL ? DAY)
        AND NOT EXISTS (SELECT 1 FROM correos x WHERE x.cuota_id = c.id AND x.tipo = 'recordatorio' AND x.estado = 'enviado')", [$dias]);
    foreach ($cuotas as $c) {
        $vars = $varsCuota($c);
        $err = send_and_log((int)$c['estudiante_id'], 'recordatorio', $c['email'], plantilla(setting('plantilla_recordatorio_asunto'), $vars), plantilla(setting('plantilla_recordatorio_cuerpo'), $vars), null, (int)$c['id']);
        if ($err) { $errores++; $out("ERROR recordatorio {$c['email']}: $err"); continue; }
        $enviados++;
        $gestion((int)$c['estudiante_id'], "Recordatorio automático enviado a {$c['email']}: {$c['concepto']} vence el " . fdate($c['fecha_vencimiento']) . '.', 'Espera respuesta');
    }
    $out('Recordatorios previos: ' . count($cuotas));
}

// 1b. Aviso el día del vencimiento
if (setting('plantilla_vencimiento_cuerpo')) {
    $cuotas = rows("$sqlCuotas AND c.fecha_vencimiento = CURDATE()
        AND NOT EXISTS (SELECT 1 FROM correos x WHERE x.cuota_id = c.id AND x.tipo = 'vencimiento' AND x.estado = 'enviado')");
    foreach ($cuotas as $c) {
        $vars = $varsCuota($c);
        $err = send_and_log((int)$c['estudiante_id'], 'vencimiento', $c['email'], plantilla(setting('plantilla_vencimiento_asunto'), $vars), plantilla(setting('plantilla_vencimiento_cuerpo'), $vars), null, (int)$c['id']);
        if ($err) { $errores++; $out("ERROR vencimiento {$c['email']}: $err"); continue; }
        $enviados++;
        $gestion((int)$c['estudiante_id'], "Aviso automático enviado a {$c['email']}: {$c['concepto']} vence hoy " . fdate($c['fecha_vencimiento']) . '.', 'Espera respuesta');
    }
    $out('Avisos de vencimiento: ' . count($cuotas));
}

// 2. Avisos de cobro por atraso
[$morosos, $tot] = morosidad([]);
if (setting('recordatorio_auto_mora', '1') === '1') {
    $cada = max(1, (int)setting('recordatorio_mora_cada_dias', '7'));
    $gracia = (int)setting('mora_dias_gracia', '0');
    $n = 0;
    foreach ($morosos as $r) {
        if (!$r['email'] || $r['dias'] <= $gracia) continue;
        $ult = val("SELECT MAX(created_at) FROM correos WHERE estudiante_id = ? AND tipo IN ('cobro','cobro_auto') AND estado = 'enviado'", [$r['estudiante_id']]);
        if ($ult && strtotime($ult) > strtotime("-$cada day")) continue;
        $vars = ['nombre' => $r['nombre'], 'cuotas' => $r['cuotas'], 'dias' => $r['dias'], 'saldo' => money($r['saldo']), 'interes' => money($r['interes']), 'total' => money($r['total']), 'curso' => $r['curso']];
        $err = send_and_log((int)$r['estudiante_id'], 'cobro_auto', $r['email'], plantilla(setting('plantilla_cobro_asunto'), $vars), plantilla(setting('plantilla_cobro_cuerpo'), $vars), null);
        if ($err) { $errores++; $out("ERROR cobro {$r['email']}: $err"); continue; }
        $enviados++; $n++;
        $gestion((int)$r['estudiante_id'], "Aviso automático de cobro enviado a {$r['email']} ({$r['cuotas']} cuota(s), {$r['dias']} días de atraso, total " . money($r['total']) . ').', 'Espera respuesta');
    }
    $out("Avisos de cobro: $n");
}

// 3. Resumen diario al dueño
$admin = setting('correo_copia_admin');
if ($admin && !val("SELECT id FROM correos WHERE tipo = 'resumen' AND DATE(created_at) = CURDATE() AND estado = 'enviado'")) {
    $ayer = date('Y-m-d', strtotime('-1 day'));
    $cobradoAyer = (float)val('SELECT COALESCE(SUM(monto + interes),0) FROM pagos WHERE anulado = 0 AND fecha_pago = ?', [$ayer]);
    $gestAyer = rows('SELECT COALESCE(u.nombre, "Automático") AS nombre, COUNT(*) AS n FROM gestiones g LEFT JOIN usuarios u ON u.id = g.usuario_id WHERE DATE(g.created_at) = ? GROUP BY u.nombre', [$ayer]);
    $body = "Resumen de cobros al " . date('d/m/Y') . "\n\n"
        . "Estudiantes con atraso: {$tot['estudiantes']}\nCuotas vencidas: {$tot['cuotas']}\nSaldo vencido: " . money($tot['saldo']) . "\nInterés moratorio: " . money($tot['interes']) . "\nTotal por cobrar: " . money($tot['total']) . "\n\n"
        . "Cobrado ayer: " . money($cobradoAyer) . "\n\nGestiones de ayer por empleado:\n"
        . ($gestAyer ? implode("\n", array_map(fn($g) => "- {$g['nombre']}: {$g['n']}", $gestAyer)) : '- Ninguna') . "\n\n"
        . "Mayores atrasos:\n" . implode("\n", array_map(fn($r) => "- {$r['nombre']}: {$r['dias']} días, " . money($r['total']), array_slice($morosos, 0, 10)));
    $err = send_and_log(null, 'resumen', $admin, 'Resumen diario de cobros - ' . setting('institucion_nombre'), $body, null);
    $out($err ? "ERROR resumen: $err" : "Resumen enviado a $admin");
}

q('INSERT INTO auditoria (usuario_id, usuario_nombre, accion, entidad, descripcion, ip) VALUES (NULL, ?, ?, ?, ?, ?)',
  ['Sistema (cron)', 'cron', 'sistema', "Tarea diaria: $enviados correo(s) enviados, $errores error(es)", client_ip()]);
$out("Listo: $enviados enviados, $errores errores.");
