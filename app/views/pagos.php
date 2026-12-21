<form class="toolbar" method="get" x-data="liveSearch" @change="queue()" @input="queue()" data-turbo-frame="resultados" data-turbo-action="advance">
  <label>Desde<input type="date" name="desde" value="<?= e($desde) ?>"></label><label>Hasta<input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
  <select name="sede"><option value="">Sede</option><?php foreach ($sedes as $s): ?><option value="<?= $s['id'] ?>" <?= input('sede') == $s['id'] ? 'selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?></select>
  <select name="metodo"><option value="">Método</option><?php foreach (metodos_pago() as $mp): ?><option <?= input('metodo') === $mp ? 'selected' : '' ?>><?= e($mp) ?></option><?php endforeach; ?></select>
  <select name="usuario"><option value="">Registrado por</option><?php foreach ($usuarios as $x): ?><option value="<?= $x['id'] ?>" <?= input('usuario') == $x['id'] ? 'selected' : '' ?>><?= e($x['nombre']) ?></option><?php endforeach; ?></select>
  <label class="check"><input type="checkbox" name="anulados" value="1" <?= input('anulados') === '1' ? 'checked' : '' ?>> Incluir anulados</label>
  <?php if (can('reportes.exportar')): ?><a class="btn" href="<?= url('reportes/exportar', ['tipo' => 'pagos', 'desde' => $desde, 'hasta' => $hasta, 'sede' => input('sede')]) ?>" data-turbo="false"><?= icon('download', 'size-4') ?>Excel</a><?php endif; ?>
</form>
<turbo-frame id="resultados" data-turbo-action="advance" class="block transition-opacity aria-busy:opacity-50">
<div class="kpis">
  <div class="kpi ok"><span>Total cobrado</span><strong><?= money($suma['principal'] + $suma['interes']) ?></strong></div>
  <div class="kpi"><span>Principal</span><strong><?= money($suma['principal']) ?></strong></div>
  <div class="kpi"><span>Intereses</span><strong><?= money($suma['interes']) ?></strong></div>
  <div class="kpi"><span>Pagos</span><strong><?= (int)$suma['cantidad'] ?></strong></div>
</div>
<div class="card flush"><div class="scroll"><table class="tbl">
  <thead><tr><th>Fecha</th><th>Estudiante</th><th>Cuota</th><th class="r">Monto</th><th class="r">Interés</th><th>Método</th><th>Registró</th><th></th></tr></thead>
  <tbody><?php foreach ($lista as $p): ?><tr class="<?= $p['anulado'] ? 'void' : '' ?>">
    <td><?= fdate($p['fecha_pago']) ?></td>
    <td><a href="<?= url('estudiantes/' . $p['estudiante_id']) ?>"><?= e($p['estudiante']) ?></a><br><small class="muted"><?= e($p['curso']) ?> · <?= e($p['sede']) ?></small></td>
    <td><?= e($p['concepto']) ?></td><td class="r"><?= money($p['monto']) ?></td><td class="r"><?= money($p['interes']) ?></td>
    <td><?= e($p['metodo']) ?><br><small><?= e($p['referencia']) ?></small></td>
    <td><small><?= e($p['usuario']) ?><br><?= fdatetime($p['created_at']) ?></small></td>
    <td class="nowrap"><?php if ($p['comprobante_archivo']): ?><a class="btn sm" target="_blank" href="<?= url('comprobantes/' . $p['id']) ?>">Comprobante</a><?php else: ?><span class="badge amber">Sin comprobante</span><?php endif; ?>
      <?php if ($p['anulado']): ?><span class="badge gray" title="<?= e($p['motivo_anulacion']) ?>">Anulado</span><?php endif; ?></td>
  </tr><?php endforeach; if (!$lista): ?><tr><td colspan="8" class="muted">Sin pagos en el periodo.</td></tr><?php endif; ?></tbody>
</table></div></div>
<?php require __DIR__ . '/_pager.php'; ?>
</turbo-frame>
