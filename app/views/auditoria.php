<form class="toolbar" method="get" x-data="liveSearch" @change="queue()" @input="queue()" data-turbo-frame="resultados" data-turbo-action="advance">
  <label>Desde<input type="date" name="desde" value="<?= e($desde) ?>"></label><label>Hasta<input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
  <select name="usuario"><option value="">Usuario</option><?php foreach ($usuarios as $x): ?><option value="<?= $x['id'] ?>" <?= input('usuario') == $x['id'] ? 'selected' : '' ?>><?= e($x['nombre']) ?></option><?php endforeach; ?></select>
  <select name="entidad"><option value="">Qué</option><?php foreach ($entidades as $x): ?><option <?= input('entidad') === $x ? 'selected' : '' ?>><?= e($x) ?></option><?php endforeach; ?></select>
  <select name="accion"><option value="">Acción</option><?php foreach ($acciones as $x): ?><option <?= input('accion') === $x ? 'selected' : '' ?>><?= e($x) ?></option><?php endforeach; ?></select>
  <input type="search" name="buscar" value="<?= e(input('buscar')) ?>" placeholder="Buscar en descripción" class="grow">
  <a class="btn" href="<?= url('reportes/exportar', ['tipo' => 'auditoria', 'desde' => $desde, 'hasta' => $hasta]) ?>" data-turbo="false"><?= icon('download', 'size-4') ?>Excel</a>
</form>
<turbo-frame id="resultados" data-turbo-action="advance" class="block transition-opacity aria-busy:opacity-50">
<div class="card flush"><table class="tbl">
  <thead><tr><th>Fecha y hora</th><th>Usuario</th><th>Acción</th><th>Descripción</th><th>IP</th></tr></thead>
  <tbody><?php foreach ($lista as $a): ?><tr class="<?= $a['accion'] === 'login_fallido' || $a['accion'] === 'anular' ? 'late' : '' ?>">
    <td class="nowrap"><small><?= fdatetime($a['created_at']) ?></small></td><td><?= e($a['usuario_nombre']) ?></td>
    <td><span class="badge"><?= e($a['accion']) ?></span> <small class="muted"><?= e($a['entidad']) ?><?= $a['entidad_id'] ? ' #' . $a['entidad_id'] : '' ?></small></td>
    <td><?= e($a['descripcion']) ?><?php if ($a['cambios']): ?><details><summary>Ver cambios</summary><?php require __DIR__ . '/_cambios.php'; ?></details><?php endif; ?></td>
    <td><small class="muted"><?= e($a['ip']) ?></small></td>
  </tr><?php endforeach; if (!$lista): ?><tr><td colspan="5" class="muted">Sin registros.</td></tr><?php endif; ?></tbody>
</table></div>
<?php require __DIR__ . '/_pager.php'; ?>
</turbo-frame>
