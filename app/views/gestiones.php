<form class="toolbar" method="get" x-data="liveSearch" @change="queue()" @input="queue()" data-turbo-frame="resultados" data-turbo-action="advance">
  <label>Desde<input type="date" name="desde" value="<?= e($desde) ?>"></label><label>Hasta<input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
  <select name="usuario"><option value="">Todos los empleados</option><?php foreach ($usuarios as $x): ?><option value="<?= $x['id'] ?>" <?= input('usuario') == $x['id'] ? 'selected' : '' ?>><?= e($x['nombre']) ?></option><?php endforeach; ?></select>
  <select name="area"><option value="">Todas las áreas</option><option value="cobro" <?= input('area') === 'cobro' ? 'selected' : '' ?>>Cobro</option><option value="matricula" <?= input('area') === 'matricula' ? 'selected' : '' ?>>Matrícula</option></select>
  <?php if (can('reportes.exportar')): ?><a class="btn" href="<?= url('reportes/exportar', ['tipo' => 'gestiones', 'desde' => $desde, 'hasta' => $hasta]) ?>" data-turbo="false"><?= icon('download', 'size-4') ?>Excel</a><?php endif; ?>
</form>
<turbo-frame id="resultados" data-turbo-action="advance" class="block transition-opacity aria-busy:opacity-50">
<?php if ($resumen): ?><div class="chips"><?php foreach ($resumen as $r): ?><span class="chip"><strong><?= e($r['usuario'] ?? 'Sistema') ?></strong> · <?= $r['area'] === 'cobro' ? 'Cobro' : 'Matrícula' ?>: <?= (int)$r['total'] ?></span><?php endforeach; ?></div><?php endif; ?>
<div class="card flush"><table class="tbl">
  <thead><tr><th>Fecha y hora</th><th>Empleado</th><th>Estudiante</th><th>Área / canal</th><th>Nota</th></tr></thead>
  <tbody><?php foreach ($lista as $g): ?><tr>
    <td class="nowrap"><small><?= fdatetime($g['created_at']) ?></small></td><td><?= e($g['usuario'] ?? 'Sistema') ?></td>
    <td><a href="<?= url('estudiantes/' . $g['estudiante_id']) ?>#gestiones"><?= e($g['estudiante']) ?></a></td>
    <td><?= $g['area'] === 'cobro' ? 'Cobro' : 'Matrícula' ?> · <?= e($g['canal']) ?><?= $g['resultado'] ? '<br><span class="badge">' . e($g['resultado']) . '</span>' : '' ?></td>
    <td><?= nl2br(e($g['nota'])) ?></td>
  </tr><?php endforeach; if (!$lista): ?><tr><td colspan="5" class="muted">Sin gestiones en el periodo.</td></tr><?php endif; ?></tbody>
</table></div>
<?php require __DIR__ . '/_pager.php'; ?>
</turbo-frame>
