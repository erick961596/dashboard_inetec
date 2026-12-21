<form class="toolbar" method="get">
  <input type="search" name="buscar" value="<?= e($f['buscar']) ?>" placeholder="Nombre o cédula" class="grow">
  <select name="sede"><option value="">Sede</option><?php foreach ($sedes as $s): ?><option value="<?= $s['id'] ?>" <?= $f['sede'] == $s['id'] ? 'selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?></select>
  <select name="curso"><option value="">Curso</option><?php foreach ($cursos as $c): ?><option value="<?= $c['id'] ?>" <?= $f['curso'] == $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?></select>
  <select name="dias_min"><option value="">Cualquier atraso</option><?php foreach ([8, 15, 30, 60, 90] as $d): ?><option value="<?= $d ?>" <?= $f['dias_min'] == $d ? 'selected' : '' ?>><?= $d ?>+ días</option><?php endforeach; ?></select>
  <label class="check"><input type="checkbox" name="pendientes_hoy" value="1" <?= $sinGestionHoy ? 'checked' : '' ?>> Sin gestión hoy</label>
  <button class="btn">Filtrar</button>
  <a class="btn" href="<?= url('reportes/exportar', ['tipo' => 'morosidad', 'sede' => $f['sede']]) ?>">⇩ Excel</a>
</form>
<div class="kpis">
  <div class="kpi"><span>Estudiantes con atraso</span><strong><?= $tot['estudiantes'] ?></strong></div>
  <div class="kpi"><span>Cuotas vencidas</span><strong><?= $tot['cuotas'] ?></strong></div>
  <div class="kpi warn"><span>Saldo vencido</span><strong><?= money($tot['saldo']) ?></strong></div>
  <div class="kpi"><span>Interés moratorio</span><strong><?= money($tot['interes']) ?></strong><small><?= e(setting('mora_tasa_mensual')) ?>% mensual · <?= e(setting('mora_dias_gracia')) ?> días de gracia</small></div>
  <div class="kpi warn"><span>Total a cobrar</span><strong><?= money($tot['total']) ?></strong></div>
</div>
<div class="card flush"><div class="scroll"><table class="tbl">
  <thead><tr><th>Estudiante</th><th>Contacto</th><th class="r">Cuotas</th><th class="r">Días atraso</th><th class="r">Saldo</th><th class="r">Interés</th><th class="r">Total</th><th>Última gestión</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($lista as $r): $hoy = isset($r['ultima']) && substr($r['ultima']['created_at'], 0, 10) === date('Y-m-d'); ?><tr>
    <td><a href="<?= url('estudiantes/' . $r['estudiante_id']) ?>"><strong><?= e($r['nombre']) ?></strong></a><br><small class="muted"><?= e($r['cedula']) ?> · <?= e($r['curso']) ?> · <?= e($r['sede']) ?></small></td>
    <td class="nowrap"><?php if ($r['telefono1']): $t = preg_replace('/\D/', '', $r['telefono1']); ?><a href="tel:<?= e($t) ?>"><?= e($r['telefono1']) ?></a> · <a href="https://wa.me/506<?= e(substr($t, -8)) ?>" target="_blank" rel="noopener">WA</a><?php endif; ?><br><small><?= e($r['email']) ?></small></td>
    <td class="r"><?= $r['cuotas'] ?></td>
    <td class="r"><span class="badge <?= $r['dias'] > 30 ? 'red' : 'amber' ?>"><?= $r['dias'] ?></span></td>
    <td class="r"><?= money($r['saldo']) ?></td><td class="r"><?= money($r['interes']) ?></td><td class="r"><strong><?= money($r['total']) ?></strong></td>
    <td class="last-g"><?php if (isset($r['ultima'])): ?><small class="<?= $hoy ? 'ok-txt' : '' ?>"><?= fdatetime($r['ultima']['created_at']) ?> · <?= e($r['ultima']['usuario']) ?></small><br><?= e(mb_strimwidth($r['ultima']['nota'], 0, 90, '…')) ?><?php else: ?><span class="badge red">Sin gestión</span><?php endif; ?></td>
    <td class="nowrap"><a class="btn sm" href="<?= url('estudiantes/' . $r['estudiante_id']) ?>#gestiones">Gestionar</a>
      <?php if (can('correos.enviar') && $r['email']): ?><form method="post" action="<?= url('estudiantes/' . $r['estudiante_id'] . '/correo-cobro') ?>" class="inline" data-confirm="¿Enviar correo de cobro a <?= e($r['email']) ?>?"><?= csrf_field() ?><button class="btn sm accent">✉</button></form><?php endif; ?>
      <?php if (can('pagos.registrar')): ?><a class="btn sm primary" href="<?= url('pagos/nuevo', ['estudiante' => $r['estudiante_id']]) ?>">Pago</a><?php endif; ?></td>
  </tr><?php endforeach; if (!$lista): ?><tr><td colspan="9" class="muted">No hay cuotas vencidas con estos filtros.</td></tr><?php endif; ?>
  </tbody></table></div></div>
