<?php $est_lbl = ['activa' => 'green', 'finalizada' => 'gray', 'retirada' => 'red']; ?>
<div class="head-actions">
  <?php if (can('matricula.editar')): ?><a class="btn" href="<?= url('estudiantes/' . $e['id'] . '/editar') ?>">Editar datos</a><?php endif; ?>
  <?php if (can('matricula.crear')): ?><a class="btn" href="<?= url('matricula/nueva', ['estudiante' => $e['id']]) ?>">＋ Otra matrícula</a><?php endif; ?>
  <?php if (can('pagos.registrar')): ?><a class="btn primary" href="<?= url('pagos/nuevo', ['estudiante' => $e['id']]) ?>">Registrar pago</a><?php endif; ?>
</div>

<div class="grid2">
  <section class="card">
    <h2>Datos del estudiante</h2>
    <dl class="dl">
      <dt>Cédula</dt><dd><?= e($e['cedula']) ?></dd>
      <dt>Nacimiento</dt><dd><?= $e['fecha_nacimiento'] ? fdate($e['fecha_nacimiento']) . ' (' . (new DateTime($e['fecha_nacimiento']))->diff(new DateTime())->y . ' años)' . (date('md', strtotime($e['fecha_nacimiento'])) === date('md') ? ' 🎂 ¡Cumple hoy!' : '') : '—' ?></dd>
      <dt>Teléfonos</dt><dd><?php foreach (array_filter([$e['telefono1'], $e['telefono2']]) as $t): ?><a href="tel:<?= e(preg_replace('/\D/', '', $t)) ?>"><?= e($t) ?></a> · <a href="https://wa.me/506<?= e(substr(preg_replace('/\D/', '', $t), -8)) ?>" target="_blank" rel="noopener">WhatsApp</a><br><?php endforeach; ?></dd>
      <dt>Correo</dt><dd><?= e($e['email']) ?: '<span class="muted">Sin correo</span>' ?></dd>
      <dt>Dirección</dt><dd><?= e(implode(', ', array_filter([$e['provincia'], $e['canton'], $e['distrito']]))) ?><br><small><?= e($e['direccion']) ?></small></dd>
      <dt>Registrado</dt><dd><small><?= fdatetime($e['created_at']) ?> por <?= e($e['creado_por'] ?? '—') ?></small></dd>
    </dl>
  </section>
  <section class="card <?= $resumen['vencido'] > 0 ? 'alert-card' : '' ?>">
    <h2>Estado de cuenta</h2>
    <?php if ($resumen['vencido'] > 0): ?>
      <div class="kpis small">
        <div class="kpi warn"><span>Vencido</span><strong><?= money($resumen['vencido']) ?></strong><small><?= $resumen['cuotas_vencidas'] ?> cuota(s)</small></div>
        <div class="kpi"><span>Días de atraso</span><strong><?= $resumen['dias'] ?></strong></div>
        <div class="kpi"><span>Interés moratorio</span><strong><?= money($resumen['interes']) ?></strong><small>Total: <?= money($resumen['vencido'] + $resumen['interes']) ?></small></div>
      </div>
      <?php if (can('correos.enviar')): ?>
      <form method="post" action="<?= url('estudiantes/' . $e['id'] . '/correo-cobro') ?>" class="inline" data-confirm="¿Enviar correo de cobro a <?= e($e['email']) ?>?">
        <?= csrf_field() ?><button class="btn accent" <?= $e['email'] ? '' : 'disabled title="Sin correo registrado"' ?>>✉ Enviar correo de cobro</button>
      </form>
      <?php endif; ?>
    <?php else: ?><p class="badge green big">Al día con sus pagos</p><?php endif; ?>
  </section>
</div>

<?php foreach ($mats as $m): ?>
<section class="card">
  <h2><?= e($m['curso']) ?> <span class="badge <?= $est_lbl[$m['estado']] ?>"><?= ucfirst($m['estado']) ?></span>
    <?php if (can('matricula.editar')): ?><a class="small" href="<?= url('matriculas/' . $m['id'] . '/editar') ?>">Editar matrícula</a><?php endif; ?></h2>
  <p class="muted small-p"><?= ucfirst($m['modalidad']) ?> · <?= e($m['sede']) ?> · Matriculado el <?= fdate($m['fecha_matricula']) ?> por <?= e($m['creado_por'] ?? '—') ?> ·
    Matrícula <?= money($m['monto_matricula']) ?><?= $m['descuento_matricula'] > 0 ? ' (desc. ' . money($m['descuento_matricula']) . ')' : '' ?> ·
    Mensualidad <?= money($m['mensualidad']) ?><?= $m['descuento_mensualidad'] > 0 ? ' (desc. ' . money($m['descuento_mensualidad']) . ')' : '' ?></p>
  <?php if ($m['observaciones']): ?><p class="small-p"><?= nl2br(e($m['observaciones'])) ?></p><?php endif; ?>
  <div class="scroll"><table class="tbl compact">
    <thead><tr><th>Cuota</th><th>Vence</th><th class="r">Monto</th><th class="r">Pagado</th><th class="r">Saldo</th><th class="r">Atraso</th><th class="r">Interés</th><th>Estado</th><th></th></tr></thead>
    <tbody><?php foreach ($cuotas[$m['id']] ?? [] as $c): ?><tr class="<?= $c['dias'] > 0 ? 'late' : '' ?>">
      <td><?= e($c['concepto']) ?></td><td><?= fdate($c['fecha_vencimiento']) ?></td>
      <td class="r"><?= money($c['monto']) ?></td><td class="r"><?= money($c['pagado']) ?></td><td class="r"><?= $c['estado'] === 'pendiente' ? money($c['saldo']) : '' ?></td>
      <td class="r"><?= $c['dias'] ? $c['dias'] . ' d' : '' ?></td><td class="r"><?= $c['interes'] > 0 ? money($c['interes']) : '' ?></td>
      <td><span class="badge <?= $c['estado'] === 'pagada' ? 'green' : ($c['estado'] === 'anulada' ? 'gray' : ($c['dias'] > 0 ? 'red' : 'amber')) ?>"><?= $c['estado'] === 'pendiente' && $c['dias'] > 0 ? 'Vencida' : ucfirst($c['estado']) ?></span></td>
      <td><?php if ($c['estado'] === 'pendiente' && can('pagos.registrar')): ?><a class="btn sm" href="<?= url('pagos/nuevo', ['estudiante' => $e['id'], 'cuota' => $c['id']]) ?>">Pagar</a><?php endif; ?></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>
</section>
<?php endforeach; ?>

<div class="grid2">
<section class="card" id="gestiones">
  <h2>Gestiones</h2>
  <?php if (can('gestiones.crear')): ?>
  <form method="post" action="<?= url('estudiantes/' . $e['id'] . '/gestion') ?>" class="form gestion-form">
    <?= csrf_field() ?>
    <div class="row">
      <label>Área<select name="area"><?php if (can('cobros.ver')): ?><option value="cobro">Cobro</option><?php endif; ?><option value="matricula">Matrícula</option></select></label>
      <label>Canal<select name="canal"><?php foreach (canales_gestion() as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></label>
      <label>Resultado<select name="resultado"><option value="">—</option><?php foreach (resultados_gestion() as $r): ?><option><?= e($r) ?></option><?php endforeach; ?></select></label>
    </div>
    <label>Nota<textarea name="nota" rows="2" required placeholder="Ej.: Se le llamó, indica que paga el viernes por SINPE"></textarea></label>
    <button class="btn primary">Guardar gestión</button>
  </form>
  <?php endif; ?>
  <ol class="timeline">
  <?php foreach ($gestiones as $g): ?><li class="<?= $g['area'] ?>">
    <div class="t-head"><strong><?= e($g['usuario'] ?? 'Sistema') ?></strong> · <?= e($g['canal']) ?><?= $g['resultado'] ? ' · <span class="badge">' . e($g['resultado']) . '</span>' : '' ?>
      <span class="t-date"><?= fdatetime($g['created_at']) ?> · <?= $g['area'] === 'cobro' ? 'Cobro' : 'Matrícula' ?></span></div>
    <div><?= nl2br(e($g['nota'])) ?></div>
  </li><?php endforeach; if (!$gestiones): ?><li class="muted">Sin gestiones todavía.</li><?php endif; ?>
  </ol>
</section>

<section class="card">
  <h2>Pagos</h2>
  <table class="tbl compact"><thead><tr><th>Fecha</th><th>Cuota</th><th class="r">Monto</th><th>Método</th><th>Registró</th><th></th></tr></thead><tbody>
  <?php foreach ($pagos as $p): ?><tr class="<?= $p['anulado'] ? 'void' : '' ?>">
    <td><?= fdate($p['fecha_pago']) ?></td><td><?= e($p['concepto']) ?></td>
    <td class="r"><?= money($p['monto'] + $p['interes']) ?><?= $p['interes'] > 0 ? '<br><small class="muted">int. ' . money($p['interes']) . '</small>' : '' ?></td>
    <td><?= e($p['metodo']) ?><?= $p['referencia'] ? '<br><small>' . e($p['referencia']) . '</small>' : '' ?></td>
    <td><small><?= e($p['usuario']) ?><br><?= fdatetime($p['created_at']) ?></small></td>
    <td class="nowrap">
      <?php if ($p['comprobante_archivo']): ?><a class="btn sm" href="<?= url('comprobantes/' . $p['id']) ?>" target="_blank">Comprobante</a><?php endif; ?>
      <?php if ($p['anulado']): ?><span class="badge gray" title="<?= e($p['motivo_anulacion']) ?>">Anulado por <?= e($p['anulado_por_nombre']) ?></span>
      <?php elseif (can('pagos.anular')): ?>
        <form method="post" action="<?= url('pagos/' . $p['id'] . '/anular') ?>" class="inline" data-prompt="Motivo de la anulación:"><?= csrf_field() ?><input type="hidden" name="motivo"><button class="btn sm danger">Anular</button></form>
      <?php endif; ?>
    </td>
  </tr><?php endforeach; if (!$pagos): ?><tr><td colspan="6" class="muted">Sin pagos registrados.</td></tr><?php endif; ?>
  </tbody></table>
  <?php if ($correos): ?><h2 class="mt">Correos enviados</h2><table class="tbl compact"><tbody>
    <?php foreach ($correos as $c): ?><tr><td><small><?= fdatetime($c['created_at']) ?></small></td><td><?= e($c['asunto']) ?></td><td><span class="badge <?= $c['estado'] === 'enviado' ? 'green' : 'red' ?>" title="<?= e($c['error']) ?>"><?= e($c['estado']) ?></span></td><td><small><?= e($c['usuario'] ?? 'Automático') ?></small></td></tr><?php endforeach; ?>
  </tbody></table><?php endif; ?>
</section>
</div>

<?php if ($historial): ?>
<section class="card"><h2>Historial de cambios (auditoría)</h2>
  <table class="tbl compact"><tbody><?php foreach ($historial as $a): ?><tr><td class="nowrap"><small><?= fdatetime($a['created_at']) ?></small></td><td><strong><?= e($a['usuario_nombre']) ?></strong></td><td><?= e($a['descripcion']) ?><?php if ($a['cambios']): ?><details><summary>Ver cambios</summary><?php require __DIR__ . '/_cambios.php'; ?></details><?php endif; ?></td></tr><?php endforeach; ?></tbody></table>
</section>
<?php endif; ?>
