<form class="card form" method="get" action="<?= url('reportes/exportar') ?>" data-turbo="false">
  <div class="row">
    <label>Desde<input type="date" name="desde" value="<?= e($desde) ?>"></label>
    <label>Hasta<input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
    <label>Sede<select name="sede"><option value="">Todas</option><?php foreach ($sedes as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['nombre']) ?></option><?php endforeach; ?></select></label>
  </div>
  <div class="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
  <?php foreach ($reportes as $k => [$nombre, $desc]): ?>
    <button class="group flex items-start gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-left transition hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-lift" name="tipo" value="<?= e($k) ?>"><span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 transition group-hover:bg-emerald-600 group-hover:text-white"><?= icon('download', 'size-5') ?></span><span><strong class="block text-slate-900"><?= e($nombre) ?></strong><span class="text-xs text-slate-500"><?= e($desc) ?></span></span></button>
  <?php endforeach; ?>
  </div>
  <p class="hint">Los reportes se descargan al instante en Excel (.xlsx) con los datos de este momento. Cada descarga queda en la auditoría.</p>
</form>
