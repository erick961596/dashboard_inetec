<form class="toolbar" method="get">
  <select name="sede" data-autosubmit><option value="">Todas las sedes</option><?php foreach ($sedes as $s): ?><option value="<?= $s['id'] ?>" <?= $sede == $s['id'] ? 'selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?></select>
  <span class="muted">Datos en tiempo real · <?= date('d/m/Y h:i a') ?></span>
</form>

<div class="kpis">
  <a class="kpi warn" href="<?= url('cobros') ?>"><span>Pendiente vencido</span><strong><?= money($tot['saldo']) ?></strong><small>+ <?= money($tot['interes']) ?> de interés moratorio</small></a>
  <a class="kpi" href="<?= url('cobros') ?>"><span>Estudiantes con atraso</span><strong><?= $tot['estudiantes'] ?></strong><small><?= $tot['cuotas'] ?> cuotas vencidas</small></a>
  <a class="kpi ok" href="<?= url('pagos') ?>"><span>Cobrado este mes</span><strong><?= money($cobrado_mes) ?></strong><small>Hoy: <?= money($cobrado_hoy) ?></small></a>
  <div class="kpi"><span>Vence en 7 días</span><strong><?= money($por_vencer) ?></strong><small>Cuotas aún al día</small></div>
  <a class="kpi" href="<?= url('estudiantes', ['estado' => 'activa']) ?>"><span>Estudiantes activos</span><strong><?= $activos ?></strong><small><?= $mat_mes ?> matrículas este mes</small></a>
</div>

<div class="grid2">
  <section class="card">
    <h2>Mayores atrasos</h2>
    <div class="aging"><?php foreach ($rangos as $k => $v): ?><div><strong><?= $v ?></strong><span><?= $k ?> días</span></div><?php endforeach; ?></div>
    <table class="tbl"><thead><tr><th>Estudiante</th><th class="r">Días</th><th class="r">Total</th><th>Última gestión</th></tr></thead><tbody>
    <?php foreach ($top as $r): ?><tr>
      <td><a href="<?= url('estudiantes/' . $r['estudiante_id']) ?>"><?= e($r['nombre']) ?></a></td>
      <td class="r"><span class="badge <?= $r['dias'] > 30 ? 'red' : 'amber' ?>"><?= $r['dias'] ?></span></td>
      <td class="r"><?= money($r['total']) ?></td>
      <td><?= isset($r['ultima']) ? '<small>' . e(fdatetime($r['ultima']['created_at'])) . ' · ' . e($r['ultima']['usuario']) . '</small>' : '<span class="badge red">Sin gestión</span>' ?></td>
    </tr><?php endforeach; if (!$top): ?><tr><td colspan="4" class="muted">No hay estudiantes con atraso. 🎉</td></tr><?php endif; ?>
    </tbody></table>
  </section>

  <section class="card">
    <h2>Actividad del equipo</h2>
    <table class="tbl"><thead><tr><th>Empleado</th><th class="r">Gestiones hoy</th><th class="r">Últimos 7 días</th><th class="r">Pagos hoy</th><th class="r">Matrículas hoy</th><th>Última acción</th></tr></thead><tbody>
    <?php foreach ($actividad as $a): ?><tr>
      <td><a href="<?= url('gestiones', ['usuario' => $a['id'], 'desde' => date('Y-m-d', strtotime('-6 day'))]) ?>"><?= e($a['nombre']) ?></a><br><small class="muted"><?= e($a['rol']) ?></small></td>
      <td class="r"><?= (int)$a['gestiones_hoy'] ?></td><td class="r"><?= (int)$a['gestiones_7d'] ?></td><td class="r"><?= (int)$a['pagos_hoy'] ?></td><td class="r"><?= (int)$a['matriculas_hoy'] ?></td>
      <td><small><?= e(fdatetime($a['ultima_accion'])) ?: '—' ?></small></td>
    </tr><?php endforeach; ?>
    </tbody></table>
    <h2 class="mt">Cumpleaños de esta semana</h2>
    <?php if ($cumples): ?><ul class="plain"><?php foreach ($cumples as $c): ?><li>🎂 <a href="<?= url('estudiantes/' . $c['id']) ?>"><?= e($c['nombre']) ?></a> · <?= date('d/m', strtotime($c['fecha_nacimiento'])) ?> <small class="muted"><?= e($c['telefono1']) ?></small></li><?php endforeach; ?></ul>
    <?php else: ?><p class="muted">Nadie cumple años en los próximos 7 días.</p><?php endif; ?>
  </section>
</div>

<?php if (can('auditoria.ver')): ?>
<section class="card">
  <h2>Últimos movimientos <a class="small" href="<?= url('auditoria') ?>">Ver toda la auditoría →</a></h2>
  <table class="tbl"><tbody><?php foreach ($ult_auditoria as $a): ?><tr><td class="nowrap"><small><?= e(fdatetime($a['created_at'])) ?></small></td><td><strong><?= e($a['usuario_nombre']) ?></strong></td><td><?= e($a['descripcion']) ?></td></tr><?php endforeach; ?></tbody></table>
</section>
<?php endif; ?>
