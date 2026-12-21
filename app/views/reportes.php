<form class="card form" method="get" action="<?= url('reportes/exportar') ?>">
  <div class="row">
    <label>Desde<input type="date" name="desde" value="<?= e($desde) ?>"></label>
    <label>Hasta<input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
    <label>Sede<select name="sede"><option value="">Todas</option><?php foreach ($sedes as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['nombre']) ?></option><?php endforeach; ?></select></label>
  </div>
  <div class="report-list">
  <?php foreach ($reportes as $k => [$nombre, $desc]): ?>
    <button class="report" name="tipo" value="<?= e($k) ?>"><strong>⇩ <?= e($nombre) ?></strong><span><?= e($desc) ?></span></button>
  <?php endforeach; ?>
  </div>
  <p class="hint">Los reportes se descargan al instante en Excel (.xlsx) con los datos de este momento. Cada descarga queda en la auditoría.</p>
</form>
