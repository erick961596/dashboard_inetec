<?php $total = max(1, array_sum($rangos)); $colors = ['1-30' => 'bg-gold-400', '31-60' => 'bg-orange-400', '61-90' => 'bg-rose-400', '90+' => 'bg-rose-600']; ?>
<div class="mb-5 flex flex-wrap items-center gap-3">
  <form method="get" class="flex items-center gap-2" data-turbo-action="replace">
    <select name="sede" onchange="this.form.requestSubmit()" class="w-auto"><option value="">Todas las sedes</option><?php foreach ($sedes as $s): ?><option value="<?= $s['id'] ?>" <?= $sede == $s['id'] ? 'selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?></select>
  </form>
  <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700"><span class="size-1.5 animate-pulse rounded-full bg-emerald-500"></span>En tiempo real · <?= date('d/m/Y h:i a') ?></span>
  <div class="ml-auto flex gap-2">
    <?php if (can('matricula.crear')): ?><a class="btn primary" href="<?= url('matricula/nueva') ?>"><?= icon('user-plus', 'size-4') ?>Nueva matrícula</a><?php endif; ?>
    <?php if (can('reportes.exportar')): ?><a class="btn" href="<?= url('reportes/exportar', ['tipo' => 'morosidad', 'sede' => $sede ?: '']) ?>" data-turbo="false"><?= icon('download', 'size-4') ?>Morosidad</a><?php endif; ?>
  </div>
</div>

<!-- Tarjeta principal -->
<div class="mb-5 grid gap-4 lg:grid-cols-3">
  <a href="<?= url('cobros') ?>" class="group relative flex flex-col justify-between overflow-hidden rounded-3xl bg-gradient-to-br from-brand-600 to-brand-800 p-6 text-white shadow-lift hover:no-underline hover:text-white lg:col-span-2 lg:p-8">
    <div class="pointer-events-none absolute -right-16 -top-16 size-64 rounded-full bg-white/5"></div>
    <div><p class="text-sm font-medium text-brand-100">Total por cobrar (vencido + interés)</p>
    <p class="mt-1 text-4xl font-semibold tracking-tight tabular-nums lg:text-5xl"><?= money($tot['total']) ?></p>
    </div><div class="mt-6 flex flex-wrap gap-x-10 gap-y-3 text-sm">
      <div><p class="text-brand-200">Saldo vencido</p><p class="font-semibold tabular-nums"><?= money($tot['saldo']) ?></p></div>
      <div><p class="text-brand-200">Interés moratorio</p><p class="font-semibold tabular-nums"><?= money($tot['interes']) ?></p></div>
      <div><p class="text-brand-200">Estudiantes con atraso</p><p class="font-semibold"><?= $tot['estudiantes'] ?> <span class="font-normal text-brand-200">· <?= $tot['cuotas'] ?> cuotas</span></p></div>
    </div>
    <div class="mt-5">
      <div class="flex h-2 overflow-hidden rounded-full bg-white/10"><?php foreach ($rangos as $k => $v) if ($v): ?><div class="<?= $colors[$k] ?>" style="width: <?= round($v / $total * 100, 1) ?>%"></div><?php endif; ?></div>
      <div class="mt-2 flex flex-wrap gap-4 text-xs text-brand-100"><?php foreach ($rangos as $k => $v): ?><span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full <?= $colors[$k] ?>"></span><?= $k ?> días: <strong class="text-white"><?= $v ?></strong></span><?php endforeach; ?></div>
    </div>
    <span class="absolute right-6 top-6 inline-flex items-center gap-1 rounded-full bg-white/10 px-3 py-1 text-xs font-medium transition group-hover:bg-gold-500 group-hover:text-slate-900">Ir a cobros <?= icon('chevron-right', 'size-3.5') ?></span>
  </a>
  <div class="grid grid-cols-2 gap-4 lg:grid-cols-2">
    <a class="kpi ok" href="<?= url('pagos') ?>"><span>Cobrado este mes</span><strong><?= money($cobrado_mes) ?></strong><small>Hoy: <?= money($cobrado_hoy) ?></small></a>
    <div class="kpi gold"><span>Vence en los próximos 7 días</span><strong><?= money($por_vencer) ?></strong><small>Cuotas todavía al día</small></div>
    <a class="kpi" href="<?= url('estudiantes', ['estado' => 'activa']) ?>"><span>Estudiantes activos</span><strong><?= $activos ?></strong><small><?= $mat_mes ?> matrícula(s) este mes</small></a>
    <a class="kpi" href="<?= url('estudiantes', ['estado' => 'activa', 'rifa' => 1]) ?>"><span>🎟 En la rifa</span><strong><?= $rifa ?></strong><small>Matriculados activos que participan</small></a>
    <a class="kpi gold col-span-2" href="<?= url('prospectos', (int)$prospectos['hoy'] ? ['hoy' => 1] : []) ?>"><span>Prospectos abiertos</span><strong><?= (int)$prospectos['abiertos'] ?></strong><small><?= (int)$prospectos['mes'] ?> nuevos este mes<?= (int)$prospectos['hoy'] ? ' · <b class="text-rose-600">' . (int)$prospectos['hoy'] . ' por contactar</b>' : '' ?></small></a>
  </div>
</div>

<div class="grid gap-5 xl:grid-cols-5">
  <section class="card flush xl:col-span-3">
    <div class="flex items-center justify-between px-5 pt-5"><h2 class="mb-0">Mayores atrasos</h2><a class="text-xs font-medium" href="<?= url('cobros') ?>">Ver todos →</a></div>
    <div class="scroll mt-3"><table class="tbl"><thead><tr><th>Estudiante</th><th class="r">Atraso</th><th class="r">Total</th><th>Última gestión</th></tr></thead><tbody>
    <?php foreach ($top as $r): ?><tr>
      <td><a class="font-medium" href="<?= url('estudiantes/' . $r['estudiante_id']) ?>"><?= e($r['nombre']) ?></a><div class="text-xs text-slate-500"><?= e($r['telefono1']) ?></div></td>
      <td class="r"><span class="badge <?= $r['dias'] > 30 ? 'red' : 'amber' ?>"><?= $r['dias'] ?> días</span></td>
      <td class="r font-semibold tabular-nums"><?= money($r['total']) ?></td>
      <td><?= isset($r['ultima']) ? '<div class="text-xs text-slate-500">' . e(fdatetime($r['ultima']['created_at'])) . '</div><div class="text-xs">' . e($r['ultima']['usuario']) . '</div>' : '<span class="badge red">Sin gestión</span>' ?></td>
    </tr><?php endforeach; if (!$top): ?><tr><td colspan="4" class="py-10 text-center text-slate-500">No hay estudiantes con atraso 🎉</td></tr><?php endif; ?>
    </tbody></table></div>
  </section>

  <div class="space-y-5 xl:col-span-2">
    <?php if (can('prospectos.ver')): $venc = array_filter($seguimientos, fn($r) => (int)$r['atraso'] >= 0); ?>
    <section class="card <?= $venc ? 'border-gold-300 ring-4 ring-gold-500/10' : '' ?>">
      <div class="mb-3 flex items-center justify-between gap-2">
        <h2 class="mb-0"><?= icon('bell', 'size-4 text-gold-600') ?>Seguimientos de prospectos</h2>
        <?php if ($venc): ?><span class="badge red"><?= count($venc) ?> para hoy</span><?php endif; ?>
      </div>
      <?php if ($seguimientos): ?><ul class="divide-y divide-slate-100">
      <?php foreach ($seguimientos as $sg): [$cuando, $col] = seguimiento_cuando($sg); $tel = preg_replace('/\D/', '', (string)$sg['telefono1']); ?>
        <li class="flex items-center gap-3 py-2.5">
          <div class="min-w-0 flex-1"><a class="block truncate font-medium text-slate-800" href="<?= url('estudiantes/' . $sg['id']) ?>"><?= e($sg['nombre']) ?></a>
            <div class="truncate text-xs text-slate-500"><?= e(implode(' · ', array_filter([$sg['prospecto_condicion'], $sg['curso']]))) ?: 'Sin curso definido' ?><?= $sg['ultima_nota'] ? ' · “' . e(mb_strimwidth($sg['ultima_nota'], 0, 60, '…')) . '”' : '' ?></div></div>
          <span class="badge <?= $col ?> shrink-0"><?= e($cuando) ?></span>
          <?php if ($tel): ?><a class="btn sm shrink-0 text-emerald-700" href="https://wa.me/506<?= e(substr($tel, -8)) ?>" target="_blank" rel="noopener" title="WhatsApp"><?= icon('whatsapp', 'size-3.5') ?></a><?php endif; ?>
        </li>
      <?php endforeach; ?></ul>
      <a class="mt-2 inline-block text-xs font-medium" href="<?= url('prospectos', ['hoy' => 1]) ?>">Ver todos los pendientes →</a>
      <?php else: ?><p class="text-slate-500">No hay seguimientos programados para los próximos 7 días.</p><?php endif; ?>
    </section>
    <?php endif; ?>
    <section class="card">
      <h2>Actividad del equipo hoy</h2>
      <ul class="divide-y divide-slate-100">
      <?php foreach ($actividad as $a): $act = (int)$a['gestiones_hoy'] + (int)$a['pagos_hoy'] + (int)$a['matriculas_hoy']; ?>
        <li class="flex items-center gap-3 py-2.5">
          <span class="flex size-9 shrink-0 items-center justify-center rounded-full <?= $act ? 'bg-brand-50 text-brand-700' : 'bg-slate-100 text-slate-400' ?> text-xs font-bold"><?= e(iniciales($a['nombre'])) ?></span>
          <div class="min-w-0 flex-1"><a class="block truncate font-medium text-slate-800" href="<?= url('gestiones', ['usuario' => $a['id'], 'desde' => date('Y-m-d', strtotime('-6 day'))]) ?>"><?= e($a['nombre']) ?></a>
            <div class="truncate text-xs text-slate-500"><?= e($a['rol']) ?> · última acción <?= $a['ultima_accion'] ? e(fdatetime($a['ultima_accion'])) : 'nunca' ?></div></div>
          <div class="flex gap-1.5 text-xs">
            <span class="badge" title="Gestiones hoy (7 días: <?= (int)$a['gestiones_7d'] ?>)"><?= icon('notes', 'size-3') ?><?= (int)$a['gestiones_hoy'] ?></span>
            <span class="badge" title="Pagos registrados hoy"><?= icon('receipt', 'size-3') ?><?= (int)$a['pagos_hoy'] ?></span>
            <span class="badge" title="Matrículas hoy"><?= icon('user-plus', 'size-3') ?><?= (int)$a['matriculas_hoy'] ?></span>
          </div>
        </li>
      <?php endforeach; ?>
      </ul>
    </section>
    <section class="card">
      <h2><?= icon('cake', 'size-4 text-gold-600') ?>Cumpleaños de esta semana</h2>
      <?php if ($cumples): ?><ul class="space-y-2"><?php foreach ($cumples as $c): $hoy = date('md', strtotime($c['fecha_nacimiento'])) === date('md'); ?>
        <li class="flex items-center justify-between gap-2"><a href="<?= url('estudiantes/' . $c['id']) ?>" class="font-medium"><?= e($c['nombre']) ?></a><span class="badge <?= $hoy ? 'amber' : '' ?>"><?= $hoy ? '¡Hoy!' : date('d/m', strtotime($c['fecha_nacimiento'])) ?></span></li>
      <?php endforeach; ?></ul><?php else: ?><p class="text-slate-500">Nadie cumple años en los próximos 7 días.</p><?php endif; ?>
    </section>
  </div>
</div>

<?php if (can('auditoria.ver')): ?>
<section class="card mt-5">
  <div class="flex items-center justify-between"><h2 class="mb-0">Últimos movimientos</h2><a class="text-xs font-medium" href="<?= url('auditoria') ?>">Ver toda la auditoría →</a></div>
  <ol class="mt-4 space-y-3 border-l border-slate-200 pl-4">
  <?php foreach ($ult_auditoria as $a): ?><li class="relative"><span class="absolute -left-[21px] top-1.5 size-2.5 rounded-full border-2 border-white bg-brand-400"></span>
    <p class="text-[13px]"><strong class="font-semibold"><?= e($a['usuario_nombre']) ?></strong> <span class="text-slate-600"><?= e(lcfirst($a['descripcion'])) ?></span></p>
    <p class="text-xs text-slate-400"><?= e(fdatetime($a['created_at'])) ?></p></li>
  <?php endforeach; ?></ol>
</section>
<?php endif; ?>
