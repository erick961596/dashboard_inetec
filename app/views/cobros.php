<form class="toolbar" method="get" x-data="liveSearch" @input="queue()" @change="queue()" data-turbo-frame="resultados" data-turbo-action="advance">
  <div class="relative grow"><span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><?= icon('search', 'size-4') ?></span>
    <input type="search" name="buscar" value="<?= e($f['buscar']) ?>" placeholder="Nombre o cédula" class="w-full! pl-9" autocomplete="off"></div>
  <select name="sede"><option value="">Todas las sedes</option><?php foreach ($sedes as $s): ?><option value="<?= $s['id'] ?>" <?= $f['sede'] == $s['id'] ? 'selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?></select>
  <select name="curso"><option value="">Todos los cursos</option><?php foreach ($cursos as $c): ?><option value="<?= $c['id'] ?>" <?= $f['curso'] == $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?></select>
  <select name="dias_min"><option value="">Cualquier atraso</option><?php foreach ([8, 15, 30, 60, 90] as $d): ?><option value="<?= $d ?>" <?= $f['dias_min'] == $d ? 'selected' : '' ?>><?= $d ?>+ días</option><?php endforeach; ?></select>
  <label class="check rounded-xl border border-slate-200 bg-white px-3 py-2"><input type="checkbox" name="pendientes_hoy" value="1" <?= $sinGestionHoy ? 'checked' : '' ?>> Sin gestión hoy</label>
  <a class="btn" href="<?= url('reportes/exportar', ['tipo' => 'morosidad', 'sede' => $f['sede'] ?: '']) ?>" data-turbo="false"><?= icon('download', 'size-4') ?>Excel</a>
</form>
<turbo-frame id="resultados" data-turbo-action="advance" class="block transition-opacity aria-busy:opacity-50">
<div class="kpis">
  <div class="kpi"><span>Estudiantes con atraso</span><strong><?= $tot['estudiantes'] ?></strong></div>
  <div class="kpi"><span>Cuotas vencidas</span><strong><?= $tot['cuotas'] ?></strong></div>
  <div class="kpi warn"><span>Saldo vencido</span><strong><?= money($tot['saldo']) ?></strong></div>
  <div class="kpi gold"><span>Interés moratorio</span><strong><?= money($tot['interes']) ?></strong><small><?= e(setting('mora_tasa_mensual')) ?>% mensual · <?= e(setting('mora_dias_gracia')) ?> días de gracia</small></div>
  <div class="kpi warn col-span-2 lg:col-span-1"><span>Total a cobrar</span><strong><?= money($tot['total']) ?></strong></div>
</div>
<div class="space-y-3">
  <?php foreach ($lista as $r): $hoy = isset($r['ultima']) && substr($r['ultima']['created_at'], 0, 10) === date('Y-m-d'); $t = preg_replace('/\D/', '', (string)$r['telefono1']); ?>
  <article class="card grid gap-4 p-4 transition hover:shadow-lift md:grid-cols-2 md:items-center 2xl:grid-cols-[minmax(0,1.2fr)_minmax(0,1.1fr)_minmax(0,1.2fr)_auto]">
    <div class="flex min-w-0 items-start gap-3">
      <span class="flex size-11 shrink-0 flex-col items-center justify-center rounded-2xl <?= $r['dias'] > 30 ? 'bg-rose-50 text-rose-700' : 'bg-gold-50 text-gold-700' ?>"><strong class="text-sm leading-none"><?= $r['dias'] ?></strong><span class="text-[9px] uppercase">días</span></span>
      <div class="min-w-0">
        <a href="<?= url('estudiantes/' . $r['estudiante_id']) ?>" data-turbo-frame="_top" class="font-semibold text-slate-900"><?= e($r['nombre']) ?></a>
        <div class="truncate text-xs text-slate-500"><?= e($r['cedula']) ?> · <?= e($r['curso']) ?> · <?= e($r['sede']) ?></div>
        <div class="mt-2 flex flex-wrap gap-1.5">
          <?php if ($t): ?><a class="btn sm" href="tel:<?= e($t) ?>"><?= icon('phone', 'size-3.5') ?><?= e($r['telefono1']) ?></a><a class="btn sm text-emerald-700" target="_blank" rel="noopener" href="https://wa.me/506<?= e(substr($t, -8)) ?>"><?= icon('whatsapp', 'size-3.5') ?>WhatsApp</a><?php endif; ?>
        </div>
      </div>
    </div>
    <div class="grid grid-cols-3 gap-x-5 gap-y-1 text-sm [&_p]:whitespace-nowrap">
      <div><p class="text-xs text-slate-500"><?= $r['cuotas'] ?> cuota(s)</p><p class="font-medium tabular-nums"><?= money($r['saldo']) ?></p></div>
      <div><p class="text-xs text-slate-500">Interés</p><p class="font-medium tabular-nums"><?= money($r['interes']) ?></p></div>
      <div><p class="text-xs text-slate-500">Total</p><p class="font-semibold tabular-nums text-rose-700"><?= money($r['total']) ?></p></div>
    </div>
    <div class="min-w-0 rounded-xl bg-slate-50 px-3 py-2 text-[13px]">
      <?php if (isset($r['ultima'])): ?><p class="text-xs <?= $hoy ? 'font-medium text-emerald-700' : 'text-slate-500' ?>"><?= $hoy ? '✓ Gestionado hoy · ' : '' ?><?= e(fdatetime($r['ultima']['created_at'])) ?> · <?= e($r['ultima']['usuario']) ?></p><p class="line-clamp-2 text-slate-700"><?= e($r['ultima']['nota']) ?></p>
      <?php else: ?><p class="font-medium text-rose-600">Sin gestiones de cobro todavía</p><?php endif; ?>
    </div>
    <div class="flex shrink-0 flex-wrap gap-2 md:justify-end">
      <a class="btn" href="<?= url('estudiantes/' . $r['estudiante_id']) ?>#gestiones" data-turbo-frame="_top"><?= icon('notes', 'size-4') ?>Gestionar</a>
      <?php if (can('correos.enviar') && $r['email']): ?><form method="post" action="<?= url('estudiantes/' . $r['estudiante_id'] . '/correo-cobro') ?>" data-turbo-frame="_top" data-turbo-confirm="Se enviará el aviso de cobro a <?= e($r['email']) ?> y quedará anotado como gestión." data-confirm-title="¿Enviar correo de cobro?" data-confirm-ok="Enviar correo"><?= csrf_field() ?><button class="btn accent" title="Enviar correo de cobro"><?= icon('mail', 'size-4') ?></button></form><?php endif; ?>
      <?php if (can('pagos.registrar')): ?><a class="btn primary" href="<?= url('pagos/nuevo', ['estudiante' => $r['estudiante_id']]) ?>" data-turbo-frame="_top"><?= icon('receipt', 'size-4') ?>Pago</a><?php endif; ?>
    </div>
  </article>
  <?php endforeach; if (!$lista): ?><div class="card py-14 text-center"><div class="mx-auto mb-3 flex size-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600"><?= icon('check', 'size-6') ?></div><p class="font-medium">No hay cuotas vencidas con estos filtros</p></div><?php endif; ?>
</div>
</turbo-frame>
