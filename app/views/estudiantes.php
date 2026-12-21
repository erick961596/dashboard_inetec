<?php $mas = array_filter(array_intersect_key($_GET, array_flip(['admision', 'modalidad', 'condicion', 'rifa', 'referido', 'monto_min', 'monto_max'])), fn($v) => $v !== ''); ?>
<form method="get" x-data="liveSearch" @input="queue()" @change="queue()" data-turbo-frame="resultados" data-turbo-action="advance" class="mb-4">
  <div class="toolbar mb-0">
    <div class="relative grow"><span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><?= icon('search', 'size-4') ?></span>
      <input type="search" name="buscar" value="<?= e(input('buscar')) ?>" placeholder="Buscar por nombre, cédula, teléfono o correo" class="w-full! pl-9" autocomplete="off"></div>
    <select name="sede"><option value="">Todas las sedes</option><?php foreach ($sedes as $s): ?><option value="<?= $s['id'] ?>" <?= input('sede') == $s['id'] ? 'selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?></select>
    <select name="curso"><option value="">Todos los cursos</option><?php foreach ($cursos as $c): ?><option value="<?= $c['id'] ?>" <?= input('curso') == $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?></select>
    <select name="estado"><option value="">Cualquier estado</option><?php foreach (['activa' => 'Activa', 'finalizada' => 'Finalizada', 'retirada' => 'Retirada'] as $k => $l): ?><option value="<?= $k ?>" <?= input('estado') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
    <button type="button" class="btn" @click="$refs.mas.classList.toggle('hidden')"><?= icon('filter', 'size-4') ?>Más filtros<?= $mas ? ' <span class="badge amber">' . count($mas) . '</span>' : '' ?></button>
    <?php if (can('matricula.crear')): ?><a class="btn primary" href="<?= url('matricula/nueva') ?>" data-turbo-frame="_top"><?= icon('user-plus', 'size-4') ?>Nueva matrícula</a><?php endif; ?>
  </div>
  <div x-ref="mas" class="<?= $mas ? '' : 'hidden' ?> mt-2 flex flex-wrap items-end gap-2 rounded-2xl border border-slate-200 bg-white p-3">
    <?php if ($admisiones): ?><label class="field mb-0 w-48 text-xs">Admisión<select name="admision"><option value="">Todas</option><?php foreach ($admisiones as $a): ?><option value="<?= $a['id'] ?>" <?= input('admision') == $a['id'] ? 'selected' : '' ?>><?= e($a['nombre']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
    <label class="field mb-0 w-44 text-xs">Modalidad<select name="modalidad"><option value="">Todas</option><?php foreach (modalidades() as $k => $l): ?><option value="<?= $k ?>" <?= input('modalidad') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
    <label class="field mb-0 w-36 text-xs">Condición<select name="condicion"><option value="">Todas</option><?php foreach (condiciones_matricula() as $cn): ?><option <?= input('condicion') === $cn ? 'selected' : '' ?>><?= e($cn) ?></option><?php endforeach; ?></select></label>
    <label class="field mb-0 w-32 text-xs">Rifa<select name="rifa"><option value="">Todos</option><option value="1" <?= input('rifa') === '1' ? 'selected' : '' ?>>Participa</option><option value="0" <?= input('rifa') === '0' ? 'selected' : '' ?>>No participa</option></select></label>
    <label class="field mb-0 w-36 text-xs">Referido<select name="referido"><option value="">Todos</option><option value="1" <?= input('referido') === '1' ? 'selected' : '' ?>>Vino referido</option><option value="0" <?= input('referido') === '0' ? 'selected' : '' ?>>Sin referido</option></select></label>
    <label class="field mb-0 w-36 text-xs">Matrícula desde (<?= e(setting('moneda', '₡')) ?>)<input name="monto_min" value="<?= e(input('monto_min')) ?>" inputmode="decimal" placeholder="0"></label>
    <label class="field mb-0 w-36 text-xs">hasta (<?= e(setting('moneda', '₡')) ?>)<input name="monto_max" value="<?= e(input('monto_max')) ?>" inputmode="decimal" placeholder="Sin límite"></label>
    <?php if ($mas): ?><a class="btn ghost sm mb-1" href="<?= url('estudiantes') ?>" data-turbo-frame="_top">Limpiar filtros</a><?php endif; ?>
  </div>
</form>
<turbo-frame id="resultados" data-turbo-action="advance" class="block transition-opacity aria-busy:opacity-50">
<div class="mb-3 flex flex-wrap items-center gap-x-5 gap-y-1 text-[13px] text-slate-500">
  <span><strong class="text-slate-800"><?= (int)$resumen['estudiantes'] ?></strong> estudiantes</span>
  <span><strong class="text-slate-800"><?= (int)$resumen['matriculas'] ?></strong> matrículas</span>
  <span><strong class="text-slate-800"><?= (int)$resumen['rifa'] ?></strong> en la rifa</span>
  <span>Matrícula pagada: <strong class="text-slate-800 tabular-nums"><?= money((float)$resumen['monto']) ?></strong></span>
  <?php if (can('reportes.exportar')): ?><a class="btn sm ml-auto" href="<?= url('estudiantes', array_merge(array_filter($_GET, fn($v) => $v !== ''), ['exportar' => 1])) ?>" data-turbo="false"><?= icon('download', 'size-3.5') ?>Exportar a Excel</a><?php endif; ?>
</div>
<div class="card flush"><div class="scroll"><table class="tbl">
  <thead><tr><th>Estudiante</th><th>Cédula</th><th>Teléfono</th><th>Curso(s)</th><th>Sede</th><th class="r">Estado de cuenta</th></tr></thead>
  <tbody>
  <?php foreach ($lista as $r): ?><tr class="cursor-pointer" onclick="if(!event.target.closest('a'))Turbo.visit(this.dataset.href)" data-href="<?= url('estudiantes/' . $r['id']) ?>">
    <td><div class="flex items-center gap-3"><span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700"><?= e(iniciales($r['nombre'])) ?></span>
      <div class="min-w-0"><a href="<?= url('estudiantes/' . $r['id']) ?>" data-turbo-frame="_top" class="font-medium text-slate-900"><?= e($r['nombre']) ?></a><div class="truncate text-xs text-slate-500"><?= e($r['email']) ?></div></div></div></td>
    <td class="tabular-nums"><?= e($r['cedula']) ?></td><td class="tabular-nums"><?= e($r['telefono1']) ?></td><td class="max-w-72 text-[13px]"><?= e($r['cursos']) ?><div class="mt-0.5 flex flex-wrap gap-1"><span class="badge"><?= e($r['condiciones']) ?></span><?php if ($r['rifa']): ?><span class="badge amber">🎟 Rifa</span><?php endif; ?><?php if ($r['referido_por']): ?><span class="badge green" title="Referido por <?= e($r['referido_por']) ?>">Referido</span><?php endif; ?></div></td><td class="text-[13px]"><?= e($r['sedes']) ?></td>
    <td class="r"><?= $r['vencido'] > 0 ? '<span class="badge red">Debe ' . money($r['vencido']) . '</span>' : '<span class="badge green">Al día</span>' ?></td>
  </tr><?php endforeach; if (!$lista): ?><tr><td colspan="6" class="py-12 text-center text-slate-500">No hay estudiantes que coincidan con la búsqueda.</td></tr><?php endif; ?>
  </tbody></table></div>
  <?php require __DIR__ . '/_pager.php'; ?>
</div>
</turbo-frame>
