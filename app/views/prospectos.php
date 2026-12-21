<?php $est = prospecto_estados(); ?>
<div class="mb-4 flex flex-wrap items-center gap-2">
  <?php foreach (['abiertos' => 'Abiertos', 'nuevo' => 'Nuevos', 'contactado' => 'Contactados', 'interesado' => 'Interesados', 'no_interesado' => 'No interesados', 'todos' => 'Todos'] as $k => $l):
    $n = $k === 'abiertos' ? ($resumen['nuevo'] ?? 0) + ($resumen['contactado'] ?? 0) + ($resumen['interesado'] ?? 0) : ($k === 'todos' ? array_sum($resumen) : ($resumen[$k] ?? 0)); ?>
    <a href="<?= url('prospectos', array_filter(['estado' => $k, 'buscar' => input('buscar'), 'curso' => input('curso'), 'condicion' => input('condicion')])) ?>" class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-[13px] font-medium transition hover:no-underline <?= $estado === $k ? 'border-brand-600 bg-brand-600 text-white hover:text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-slate-800' ?>"><?= $l ?> <span class="rounded-full px-1.5 text-xs <?= $estado === $k ? 'bg-white/20' : 'bg-slate-100' ?>"><?= (int)$n ?></span></a>
  <?php endforeach; ?>
  <div class="ml-auto flex gap-2">
    <?php if (can('reportes.exportar')): ?><a class="btn" href="<?= url('reportes/exportar', ['tipo' => 'prospectos']) ?>" data-turbo="false"><?= icon('download', 'size-4') ?>Excel</a><?php endif; ?>
    <?php if (can('matricula.crear')): ?><a class="btn primary" href="<?= url('matricula/nueva', ['tipo' => 'prospecto']) ?>"><?= icon('plus', 'size-4') ?>Nuevo prospecto</a><?php endif; ?>
  </div>
</div>
<form class="toolbar" method="get" x-data="liveSearch" @input="queue()" @change="queue()" data-turbo-frame="resultados" data-turbo-action="advance">
  <input type="hidden" name="estado" value="<?= e($estado) ?>">
  <div class="relative grow"><span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><?= icon('search', 'size-4') ?></span>
    <input type="search" name="buscar" value="<?= e(input('buscar')) ?>" placeholder="Buscar por nombre, cédula, teléfono o correo" class="w-full! pl-9" autocomplete="off"></div>
  <select name="curso"><option value="">Cualquier curso</option><?php foreach ($cursos as $c): ?><option value="<?= $c['id'] ?>" <?= input('curso') == $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?><option value="otro" <?= input('curso') === 'otro' ? 'selected' : '' ?>>Cursos que no ofrecemos</option></select>
  <select name="condicion"><option value="">Cualquier condición</option><?php foreach (condiciones_prospecto() as $cn): ?><option <?= input('condicion') === $cn ? 'selected' : '' ?>><?= e($cn) ?></option><?php endforeach; ?></select>
  <select name="origen"><option value="">Cualquier origen</option><?php foreach (origenes() as $o): ?><option <?= input('origen') === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select>
  <label class="check rounded-xl border border-slate-200 bg-white px-3 py-2"><input type="checkbox" name="hoy" value="1" <?= input('hoy') === '1' ? 'checked' : '' ?>> Seguimiento para hoy<?= $pendHoy ? ' <span class="badge red">' . $pendHoy . '</span>' : '' ?></label>
</form>
<turbo-frame id="resultados" data-turbo-action="advance" class="block transition-opacity aria-busy:opacity-50">
<div class="card flush"><div class="scroll"><table class="tbl">
  <thead><tr><th>Prospecto</th><th>Interés</th><th>Condición / estado</th><th>Próximo seguimiento</th><th>Último seguimiento</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($lista as $r): [$lbl, $col] = $est[$r['prospecto_estado'] ?? 'nuevo'] ?? $est['nuevo']; $t = preg_replace('/\D/', '', (string)$r['telefono1']);
    $vencido = $r['proximo_contacto'] && $r['proximo_contacto'] <= date('Y-m-d'); ?>
  <tr>
    <td><div class="flex items-center gap-3"><span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-gold-50 text-xs font-bold text-gold-700"><?= e(iniciales($r['nombre'])) ?></span>
      <div class="min-w-0"><a href="<?= url('estudiantes/' . $r['id']) ?>" data-turbo-frame="_top" class="font-medium text-slate-900"><?= e($r['nombre']) ?></a>
        <div class="text-xs text-slate-500"><?= e($r['telefono1'] ?: $r['email']) ?><?= $r['origen'] ? ' · vía ' . e($r['origen']) : '' ?></div></div></div></td>
    <td class="text-[13px]"><?= $r['curso_interes'] ? e($r['curso_interes']) : ($r['curso_interes_texto'] ? e($r['curso_interes_texto']) . ' <span class="badge amber">No disponible</span>' : '—') ?><?= $r['modalidad_interes'] ? '<div class="text-xs text-slate-500">' . e(modalidad_label($r['modalidad_interes'])) . ($r['sede_interes'] ? ' · ' . e($r['sede_interes']) : '') . '</div>' : '' ?></td>
    <td><?php if ($r['prospecto_condicion']): ?><span class="badge <?= $r['prospecto_condicion'] === 'Descartar' ? 'gray' : 'amber' ?>"><?= e($r['prospecto_condicion']) ?></span><br><?php endif; ?><span class="badge <?= $col ?> mt-1"><?= $lbl ?></span></td>
    <td class="nowrap"><?= $r['proximo_contacto'] ? '<span class="badge ' . ($vencido ? 'red' : '') . '">' . ($r['proximo_contacto'] === date('Y-m-d') ? 'Hoy' : fdate($r['proximo_contacto'])) . '</span>' : '<span class="text-xs text-slate-400">—</span>' ?></td>
    <td class="max-w-72 text-[13px]"><?php if ($r['ultima_gestion']): ?><div class="text-xs text-slate-500"><?= fdatetime($r['ultima_gestion']) ?></div><div class="line-clamp-2"><?= e($r['ultima_nota']) ?></div><?php else: ?><span class="text-xs text-slate-400">Registrado <?= fdate($r['created_at']) ?> por <?= e($r['creado_por']) ?></span><?php endif; ?></td>
    <td class="r nowrap">
      <?php if ($t): ?><a class="btn sm text-emerald-700" href="https://wa.me/506<?= e(substr($t, -8)) ?>" target="_blank" rel="noopener" title="WhatsApp"><?= icon('whatsapp', 'size-3.5') ?></a><?php endif; ?>
      <span class="inline-block text-left" x-data="{ open: false }">
        <button type="button" class="btn sm" @click="open = !open"><?= icon('message', 'size-3.5') ?>Comentar</button>
        <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-slate-900/30 backdrop-blur-[2px]" @click="open = false"></div>
        <form x-show="open" x-cloak x-transition method="post" action="<?= url('estudiantes/' . $r['id'] . '/prospecto') ?>" data-turbo-frame="_top"
              class="fixed inset-x-4 top-24 z-50 mx-auto max-w-md whitespace-normal rounded-2xl border border-slate-200 bg-white p-5 text-left shadow-2xl" @keydown.escape="open = false">
          <?= csrf_field() ?><input type="hidden" name="solo_comentario" value="1">
          <p class="mb-2 text-sm font-semibold text-slate-900">Comentario para <?= e($r['nombre']) ?></p>
          <textarea name="nota" rows="3" required placeholder="Ej.: Llamé, pide la proforma del IMAS" x-init="$watch('open', v => v && $nextTick(() => $el.focus()))"></textarea>
          <label class="mt-2 block text-xs font-medium text-slate-600">Fecha de próximo seguimiento<input type="date" name="proximo_contacto" value="<?= e($r['proximo_contacto']) ?>" class="mt-1"></label>
          <div class="mt-2 flex justify-end gap-2"><button type="button" class="btn sm" @click="open = false">Cancelar</button><button class="btn sm primary">Guardar</button></div>
        </form>
      </span>
      <a class="btn sm" href="<?= url('estudiantes/' . $r['id']) ?>#gestiones" data-turbo-frame="_top">Ver</a>
      <?php if (can('matricula.crear')): ?><a class="btn sm primary" href="<?= url('matricula/nueva', ['estudiante' => $r['id']]) ?>" data-turbo-frame="_top">Matricular</a><?php endif; ?>
    </td>
  </tr>
  <?php endforeach; if (!$lista): ?><tr><td colspan="6" class="py-12 text-center text-slate-500">No hay prospectos con estos filtros.</td></tr><?php endif; ?>
  </tbody></table></div>
  <?php require __DIR__ . '/_pager.php'; ?>
</div>
</turbo-frame>
