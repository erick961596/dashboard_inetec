<form class="toolbar" method="get" x-data="liveSearch" @input="queue()" @change="queue()" data-turbo-frame="resultados" data-turbo-action="advance">
  <div class="relative grow"><span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><?= icon('search', 'size-4') ?></span>
    <input type="search" name="buscar" value="<?= e(input('buscar')) ?>" placeholder="Buscar por nombre, cédula, teléfono o correo" class="w-full! pl-9" autocomplete="off"></div>
  <select name="sede"><option value="">Todas las sedes</option><?php foreach ($sedes as $s): ?><option value="<?= $s['id'] ?>" <?= input('sede') == $s['id'] ? 'selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?></select>
  <select name="curso"><option value="">Todos los cursos</option><?php foreach ($cursos as $c): ?><option value="<?= $c['id'] ?>" <?= input('curso') == $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?></select>
  <select name="estado"><option value="">Cualquier estado</option><?php foreach (['activa' => 'Activa', 'finalizada' => 'Finalizada', 'retirada' => 'Retirada'] as $k => $l): ?><option value="<?= $k ?>" <?= input('estado') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <?php if (can('matricula.crear')): ?><a class="btn primary" href="<?= url('matricula/nueva') ?>" data-turbo-frame="_top"><?= icon('user-plus', 'size-4') ?>Nueva matrícula</a><?php endif; ?>
</form>
<turbo-frame id="resultados" data-turbo-action="advance" class="block transition-opacity aria-busy:opacity-50">
<div class="card flush"><div class="scroll"><table class="tbl">
  <thead><tr><th>Estudiante</th><th>Cédula</th><th>Teléfono</th><th>Curso(s)</th><th>Sede</th><th class="r">Estado de cuenta</th></tr></thead>
  <tbody>
  <?php foreach ($lista as $r): ?><tr class="cursor-pointer" onclick="if(!event.target.closest('a'))Turbo.visit(this.dataset.href)" data-href="<?= url('estudiantes/' . $r['id']) ?>">
    <td><div class="flex items-center gap-3"><span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700"><?= e(iniciales($r['nombre'])) ?></span>
      <div class="min-w-0"><a href="<?= url('estudiantes/' . $r['id']) ?>" data-turbo-frame="_top" class="font-medium text-slate-900"><?= e($r['nombre']) ?></a><div class="truncate text-xs text-slate-500"><?= e($r['email']) ?></div></div></div></td>
    <td class="tabular-nums"><?= e($r['cedula']) ?></td><td class="tabular-nums"><?= e($r['telefono1']) ?></td><td class="max-w-72 text-[13px]"><?= e($r['cursos']) ?></td><td class="text-[13px]"><?= e($r['sedes']) ?></td>
    <td class="r"><?= $r['vencido'] > 0 ? '<span class="badge red">Debe ' . money($r['vencido']) . '</span>' : '<span class="badge green">Al día</span>' ?></td>
  </tr><?php endforeach; if (!$lista): ?><tr><td colspan="6" class="py-12 text-center text-slate-500">No hay estudiantes que coincidan con la búsqueda.</td></tr><?php endif; ?>
  </tbody></table></div>
  <?php require __DIR__ . '/_pager.php'; ?>
</div>
</turbo-frame>
