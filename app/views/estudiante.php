<?php $est_lbl = ['activa' => 'green', 'finalizada' => 'gray', 'retirada' => 'red']; $tels = array_filter([$e['telefono1'], $e['telefono2']]);
$cumpleHoy = $e['fecha_nacimiento'] && date('md', strtotime($e['fecha_nacimiento'])) === date('md'); ?>
<!-- Encabezado -->
<div class="card mb-5 flex flex-col gap-5 lg:flex-row lg:items-center">
  <div class="flex flex-1 items-center gap-4">
    <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-brand-600 text-lg font-bold text-white"><?= e(iniciales($e['nombre'])) ?></span>
    <div class="min-w-0">
      <h2 class="mb-0.5 text-lg"><?= e($e['nombre']) ?><?php if ($cumpleHoy): ?><span class="badge amber"><?= icon('cake', 'size-3') ?>¡Cumple hoy!</span><?php endif; ?></h2>
      <p class="flex flex-wrap gap-x-4 gap-y-1 text-[13px] text-slate-500">
        <span class="inline-flex items-center gap-1"><?= icon('id', 'size-3.5') ?><?= e($e['cedula']) ?></span>
        <?php if ($e['fecha_nacimiento']): ?><span class="inline-flex items-center gap-1"><?= icon('calendar', 'size-3.5') ?><?= fdate($e['fecha_nacimiento']) ?> (<?= (new DateTime($e['fecha_nacimiento']))->diff(new DateTime())->y ?> años)</span><?php endif; ?>
        <?php if ($e['email']): ?><span class="inline-flex items-center gap-1"><?= icon('mail', 'size-3.5') ?><?= e($e['email']) ?></span><?php endif; ?>
      </p>
    </div>
  </div>
  <div class="flex flex-wrap gap-2">
    <?php foreach ($tels as $t): $d = preg_replace('/\D/', '', $t); ?>
      <a class="btn" href="tel:<?= e($d) ?>"><?= icon('phone', 'size-4') ?><?= e($t) ?></a>
      <a class="btn text-emerald-700" href="https://wa.me/506<?= e(substr($d, -8)) ?>" target="_blank" rel="noopener" title="WhatsApp"><?= icon('whatsapp', 'size-4') ?></a>
    <?php endforeach; ?>
    <?php if (can('matricula.editar')): ?><a class="btn" href="<?= url('estudiantes/' . $e['id'] . '/editar') ?>"><?= icon('pencil', 'size-4') ?>Editar</a><?php endif; ?>
    <?php if (can('matricula.crear')): ?><a class="btn" href="<?= url('matricula/nueva', ['estudiante' => $e['id']]) ?>"><?= icon('plus', 'size-4') ?>Matrícula</a><?php endif; ?>
    <?php if ($mats && can('pagos.registrar')): ?><a class="btn primary" href="<?= url('pagos/nuevo', ['estudiante' => $e['id']]) ?>"><?= icon('receipt', 'size-4') ?>Registrar pago</a><?php endif; ?>
  </div>
</div>

<div class="grid gap-5 xl:grid-cols-3">
  <div class="space-y-5 xl:col-span-2">
    <?php if (!$mats): $pe = prospecto_estados(); [$plbl, $pcol] = $pe[$e['prospecto_estado'] ?? 'nuevo'] ?? $pe['nuevo']; ?>
    <!-- Prospecto -->
    <section class="card border-gold-300">
      <div class="mb-4 flex flex-wrap items-center gap-3">
        <span class="flex size-10 items-center justify-center rounded-xl bg-gold-50 text-gold-700"><?= icon('sparkles', 'size-5') ?></span>
        <div class="flex-1"><p class="font-semibold text-slate-900">Prospecto <span class="badge <?= $pcol ?>"><?= $plbl ?></span><?php if ($e['prospecto_condicion']): ?> <span class="badge amber"><?= e($e['prospecto_condicion']) ?></span><?php endif; ?></p>
          <p class="text-[13px] text-slate-500">Interesado en <strong><?= e($e['curso_interes_id'] ? (array_column($cursos, 'nombre', 'id')[$e['curso_interes_id']] ?? '—') : ($e['curso_interes_texto'] ? $e['curso_interes_texto'] . ' (no disponible)' : 'curso por definir')) ?></strong><?= $e['origen'] ? ' · nos conoció por ' . e($e['origen']) : '' ?></p></div>
        <?php if (can('matricula.crear')): ?><a class="btn primary" href="<?= url('matricula/nueva', ['estudiante' => $e['id']]) ?>"><?= icon('user-plus', 'size-4') ?>Matricular ahora</a><?php endif; ?>
      </div>
      <?php if (can('prospectos.ver')): ?>
      <form method="post" action="<?= url('estudiantes/' . $e['id'] . '/prospecto') ?>" class="form rounded-2xl bg-slate-50/70 p-4" x-data="{ otro: <?= $e['curso_interes_texto'] && !$e['curso_interes_id'] ? 'true' : 'false' ?> }">
        <?= csrf_field() ?>
        <div class="row">
          <label>Condición<select name="prospecto_condicion"><option value="">Sin definir</option><?php foreach (condiciones_prospecto() as $cn): ?><option <?= $e['prospecto_condicion'] === $cn ? 'selected' : '' ?>><?= e($cn) ?></option><?php endforeach; ?></select></label>
          <label>Estado<select name="prospecto_estado"><?php foreach ($pe as $k => [$l]) if ($k !== 'matriculado'): ?><option value="<?= $k ?>" <?= ($e['prospecto_estado'] ?? 'nuevo') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endif; ?></select></label>
          <label>Fecha de próximo seguimiento<input type="date" name="proximo_contacto" value="<?= e($e['proximo_contacto']) ?>"></label>
          <label>Curso de interés<select name="curso_interes_id" @change="otro = $el.value === 'otro'"><option value="">Por definir</option><?php foreach ($cursos as $c): ?><option value="<?= $c['id'] ?>" <?= $e['curso_interes_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?><option value="otro" <?= $e['curso_interes_texto'] && !$e['curso_interes_id'] ? 'selected' : '' ?>>Otro (no disponible)…</option></select>
            <input name="curso_interes_texto" value="<?= e($e['curso_interes_texto']) ?>" x-show="otro" x-cloak placeholder="¿Qué curso busca?" class="mt-1.5"></label>
        </div>
        <input type="hidden" name="modalidad_interes" value="<?= e($e['modalidad_interes']) ?>"><input type="hidden" name="sede_interes_id" value="<?= e($e['sede_interes_id']) ?>"><input type="hidden" name="origen" value="<?= e($e['origen']) ?>">
        <label>Comentario (opcional)<textarea name="nota" rows="2" placeholder="Ej.: Le escribí por WhatsApp, espera la próxima admisión"></textarea></label>
        <button class="btn accent">Guardar seguimiento</button>
      </form>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <!-- Estado de cuenta -->
    <?php if (!$mats): ?>
    <?php elseif ($resumen['vencido'] > 0): ?>
    <section class="flex flex-col gap-4 rounded-2xl border border-rose-200 bg-gradient-to-br from-rose-50 to-white p-5 sm:flex-row sm:items-center">
      <div class="flex-1">
        <p class="text-sm font-medium text-rose-700">Tiene <?= $resumen['cuotas_vencidas'] ?> cuota(s) vencida(s) · <?= $resumen['dias'] ?> días de atraso</p>
        <p class="mt-1 text-3xl font-semibold tracking-tight text-slate-900 tabular-nums"><?= money($resumen['vencido'] + $resumen['interes']) ?></p>
        <p class="text-[13px] text-slate-500">Saldo <?= money($resumen['vencido']) ?> + interés moratorio <?= money($resumen['interes']) ?></p>
      </div>
      <?php if (can('correos.enviar')): ?>
      <form method="post" action="<?= url('estudiantes/' . $e['id'] . '/correo-cobro') ?>" data-turbo-confirm="Se enviará el aviso de cobro a <?= e($e['email']) ?> y quedará anotado en las gestiones." data-confirm-title="¿Enviar correo de cobro?" data-confirm-ok="Enviar correo">
        <?= csrf_field() ?><button class="btn accent lg" <?= $e['email'] ? '' : 'disabled title="Sin correo registrado"' ?>><?= icon('mail', 'size-4') ?>Enviar correo de cobro</button>
      </form>
      <?php endif; ?>
    </section>
    <?php else: ?>
    <section class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 text-emerald-800"><span class="flex size-8 items-center justify-center rounded-full bg-emerald-500 text-white"><?= icon('check', 'size-4') ?></span><p class="font-medium">Al día con sus pagos</p></section>
    <?php endif; ?>

    <!-- Matrículas y cuotas -->
    <?php foreach ($mats as $m): $cs = $cuotas[$m['id']] ?? []; $pagadas = count(array_filter($cs, fn($c) => $c['estado'] === 'pagada')); $tot = count(array_filter($cs, fn($c) => $c['estado'] !== 'anulada')); ?>
    <section class="card flush" x-data="{ open: <?= $m['estado'] === 'activa' ? 'true' : 'false' ?> }">
      <button type="button" class="flex w-full items-center gap-4 p-5 text-left" @click="open = !open">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><?= icon('book', 'size-5') ?></span>
        <span class="min-w-0 flex-1">
          <span class="flex flex-wrap items-center gap-2 font-semibold text-slate-900"><?= e($m['curso']) ?> <span class="badge <?= $est_lbl[$m['estado']] ?>"><?= ucfirst($m['estado']) ?></span></span>
          <span class="block text-[13px] text-slate-500"><?= e(modalidad_label($m['modalidad'])) ?> · <span class="font-medium text-brand-700"><?= e($m['condicion'] ?? 'REGULAR') ?></span><?= !empty($m['rifa']) ? ' · 🎟 rifa' : '' ?><?= !empty($m['referido_por']) ? ' · referido por ' . e($m['referido_por']) : '' ?> · <?= e($m['sede']) ?><?= $m['admision'] ? ' · ' . e($m['admision']) : '' ?> · desde <?= fdate($m['fecha_matricula']) ?> · mensualidad <?= money($m['mensualidad'] - $m['descuento_mensualidad']) ?><?= ($m['frecuencia'] ?? '') === 'cada4' ? ' cada 4 semanas' : '' ?><?= $m['descuento_mensualidad'] > 0 ? ' (desc. ' . money($m['descuento_mensualidad']) . ')' : '' ?></span>
        </span>
        <span class="hidden w-40 sm:block"><span class="flex justify-between text-xs text-slate-500"><span><?= $pagadas ?>/<?= $tot ?> pagadas</span></span><span class="mt-1 block h-1.5 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-full bg-emerald-500" style="width: <?= $tot ? round($pagadas / $tot * 100) : 0 ?>%"></span></span></span>
        <span class="text-slate-400 transition" :class="open && 'rotate-90'"><?= icon('chevron-right') ?></span>
      </button>
      <div x-show="open" x-collapse>
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-slate-100 bg-slate-50/60 px-5 py-2.5 text-xs text-slate-500">
          <span>Matrícula <?= money($m['monto_matricula']) ?><?= $m['descuento_matricula'] > 0 ? ' (desc. ' . money($m['descuento_matricula']) . ')' : '' ?></span>
          <span>Matriculado por <?= e($m['creado_por'] ?? '—') ?></span>
          <?php if ($m['observaciones']): ?><span>Obs.: <?= e($m['observaciones']) ?></span><?php endif; ?>
          <?php if (can('matricula.editar')): ?><a class="ml-auto font-medium" href="<?= url('matriculas/' . $m['id'] . '/editar') ?>">Editar matrícula</a><?php endif; ?>
        </div>
        <div class="scroll"><table class="tbl compact">
          <thead><tr><th>Cuota</th><th>Vence</th><th class="r">Monto</th><th class="r">Pagado</th><th class="r">Saldo</th><th class="r">Interés</th><th>Estado</th><th></th></tr></thead>
          <tbody><?php foreach ($cs as $c): ?><tr class="<?= $c['dias'] > 0 ? 'late' : '' ?>">
            <td class="font-medium"><?= e($c['concepto']) ?></td><td class="tabular-nums"><?= fdate($c['fecha_vencimiento']) ?></td>
            <td class="r tabular-nums"><?= money($c['monto']) ?></td><td class="r tabular-nums text-slate-500"><?= (float)$c['pagado'] ? money($c['pagado']) : '—' ?></td>
            <td class="r tabular-nums"><?= $c['estado'] === 'pendiente' ? money($c['saldo']) : '' ?></td>
            <td class="r tabular-nums text-rose-700"><?= $c['interes'] > 0 ? money($c['interes']) : '' ?></td>
            <td><span class="badge <?= $c['estado'] === 'pagada' ? 'green' : ($c['estado'] === 'anulada' ? 'gray' : ($c['dias'] > 0 ? 'red' : 'amber')) ?>"><?= $c['estado'] === 'pendiente' && $c['dias'] > 0 ? 'Vencida · ' . $c['dias'] . ' d' : ucfirst($c['estado']) ?></span></td>
            <td class="r"><?php if ($c['estado'] === 'pendiente' && can('pagos.registrar')): ?><a class="btn sm" href="<?= url('pagos/nuevo', ['estudiante' => $e['id'], 'cuota' => $c['id']]) ?>">Pagar</a><?php endif; ?></td>
          </tr><?php endforeach; ?></tbody>
        </table></div>
      </div>
    </section>
    <?php endforeach; ?>

    <!-- Pagos -->
    <?php if ($mats): ?>
    <section class="card flush">
      <h2 class="px-5 pt-5">Pagos</h2>
      <div class="scroll"><table class="tbl compact"><thead><tr><th>Fecha</th><th>Cuota</th><th class="r">Monto</th><th>Método</th><th>Registró</th><th></th></tr></thead><tbody>
      <?php foreach ($pagos as $p): ?><tr class="<?= $p['anulado'] ? 'void' : '' ?>">
        <td class="tabular-nums"><?= fdate($p['fecha_pago']) ?></td><td><?= e($p['concepto']) ?></td>
        <td class="r tabular-nums"><span class="font-medium"><?= money($p['monto'] + $p['interes']) ?></span><?= $p['interes'] > 0 ? '<div class="text-xs text-slate-500">int. ' . money($p['interes']) . '</div>' : '' ?></td>
        <td><?= e($p['metodo']) ?><?= $p['referencia'] ? '<div class="text-xs text-slate-500">' . e($p['referencia']) . '</div>' : '' ?></td>
        <td class="text-xs text-slate-500"><?= e($p['usuario']) ?><br><?= fdatetime($p['created_at']) ?></td>
        <td class="r nowrap">
          <?php if ($p['comprobante_archivo']): ?><a class="btn sm" href="<?= url('comprobantes/' . $p['id']) ?>" target="_blank" data-turbo="false"><?= icon('file', 'size-3.5') ?>Comprobante</a><?php endif; ?>
          <?php if ($p['anulado']): ?><span class="badge gray" title="<?= e($p['motivo_anulacion']) ?>">Anulado por <?= e($p['anulado_por_nombre']) ?></span>
          <?php elseif (can('pagos.anular')): ?><form method="post" action="<?= url('pagos/' . $p['id'] . '/anular') ?>" class="inline" data-prompt="La cuota volverá a quedar pendiente. Esta acción queda registrada en la auditoría." data-prompt-title="Anular pago de <?= e(money($p['monto'] + $p['interes'])) ?>" data-prompt-ok="Anular pago"><?= csrf_field() ?><input type="hidden" name="motivo"><button class="btn sm danger">Anular</button></form><?php endif; ?>
        </td>
      </tr><?php endforeach; if (!$pagos): ?><tr><td colspan="6" class="py-8 text-center text-slate-500">Sin pagos registrados.</td></tr><?php endif; ?>
      </tbody></table></div>
    </section>
    <?php endif; ?>
  </div>

  <!-- Columna derecha -->
  <div class="space-y-5">
    <turbo-frame id="gestiones" class="block">
    <?php require __DIR__ . '/_flash_tpl.php'; ?>
    <section class="card" id="gestiones-card">
      <h2><?= $mats ? 'Gestiones' : 'Comentarios y seguimiento' ?></h2>
      <?php if (can('gestiones.crear')): ?>
      <form method="post" action="<?= url('estudiantes/' . $e['id'] . '/gestion') ?>" class="mb-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-3" x-data="{ canal: 'Llamada', res: '' }">
        <?= csrf_field() ?>
        <input type="hidden" name="canal" :value="canal"><input type="hidden" name="resultado" :value="res">
        <div class="mb-2 flex flex-wrap gap-1.5"><?php foreach (canales_gestion() as $c): ?><button type="button" class="rounded-full border px-2.5 py-1 text-xs transition" :class="canal === <?= e(json_encode($c)) ?> ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300'" @click="canal = <?= e(json_encode($c)) ?>"><?= e($c) ?></button><?php endforeach; ?></div>
        <textarea name="nota" rows="3" required placeholder="<?= $mats ? '¿Qué se habló? Ej.: Se le llamó, promete pagar el viernes por SINPE' : 'Escriba un comentario. Ej.: Pidió info de horarios, espera la proforma del IMAS' ?>"></textarea>
        <div class="mt-2 flex flex-wrap items-center gap-2">
          <select x-model="res" class="w-auto! flex-1 py-1.5 text-xs"><option value="">Resultado…</option><?php foreach (resultados_gestion() as $r): ?><option><?= e($r) ?></option><?php endforeach; ?></select>
          <?php if (can('cobros.ver') && $mats): ?><select name="area" class="w-auto! py-1.5 text-xs"><option value="cobro">Cobro</option><option value="matricula">Matrícula</option></select><?php else: ?><input type="hidden" name="area" value="matricula"><?php endif; ?>
          <button class="btn primary sm">Guardar</button>
        </div>
      </form>
      <?php endif; ?>
      <ol class="relative max-h-[640px] space-y-4 overflow-y-auto border-l-2 border-slate-100 pl-4">
      <?php foreach ($gestiones as $i => $g): ?><li class="relative <?= $i === 0 && (time() - strtotime($g['created_at']) < 15) ? 'animate-pulse' : '' ?>">
        <span class="absolute -left-[23px] top-1 size-3 rounded-full border-2 border-white <?= $g['area'] === 'cobro' ? 'bg-gold-500' : 'bg-brand-500' ?>"></span>
        <div class="flex flex-wrap items-center gap-x-2 text-xs text-slate-500"><strong class="text-slate-800"><?= e($g['usuario'] ?? 'Automático') ?></strong><span><?= e($g['canal']) ?></span><?php if ($g['resultado']): ?><span class="badge"><?= e($g['resultado']) ?></span><?php endif; ?></div>
        <p class="mt-1 text-[13px] text-slate-700"><?= nl2br(e($g['nota'])) ?></p>
        <p class="mt-0.5 text-[11px] text-slate-400"><?= fdatetime($g['created_at']) ?> · <?= $g['area'] === 'cobro' ? 'Cobro' : 'Matrícula' ?></p>
      </li><?php endforeach; if (!$gestiones): ?><li class="text-slate-500">Sin gestiones todavía.</li><?php endif; ?>
      </ol>
    </section>
    </turbo-frame>

    <section class="card">
      <h2>Datos de contacto</h2>
      <dl class="dl text-[13px]">
        <dt>Dirección</dt><dd><?= e(implode(', ', array_filter([$e['provincia'], $e['canton'], $e['distrito']]))) ?: '—' ?><?= $e['direccion'] ? '<div class="text-slate-500">' . e($e['direccion']) . '</div>' : '' ?></dd>
        <dt>Correo</dt><dd><?= e($e['email']) ?: '<span class="text-slate-400">Sin correo</span>' ?></dd>
        <dt>Registrado</dt><dd class="text-slate-500"><?= fdatetime($e['created_at']) ?><br>por <?= e($e['creado_por'] ?? '—') ?></dd>
      </dl>
      <?php if ($correos): ?><h2 class="mt">Correos enviados</h2><ul class="space-y-2 text-[13px]">
        <?php foreach ($correos as $c): ?><li class="flex items-start justify-between gap-2"><span><span class="block"><?= e($c['asunto']) ?></span><span class="text-xs text-slate-500"><?= fdatetime($c['created_at']) ?> · <?= e($c['usuario'] ?? 'Automático') ?></span></span><span class="badge <?= $c['estado'] === 'enviado' ? 'green' : 'red' ?>" title="<?= e($c['error']) ?>"><?= e($c['estado']) ?></span></li><?php endforeach; ?>
      </ul><?php endif; ?>
    </section>
  </div>
</div>

<?php if ($historial): ?>
<section class="card mt-5" x-data="{ open: false }">
  <button type="button" class="flex w-full items-center justify-between text-left" @click="open = !open"><h2 class="mb-0"><?= icon('shield', 'size-4 text-brand-600') ?>Historial de cambios (auditoría)</h2><span class="text-slate-400 transition" :class="open && 'rotate-90'"><?= icon('chevron-right') ?></span></button>
  <div x-show="open" x-collapse><table class="tbl compact mt-3"><tbody><?php foreach ($historial as $a): ?><tr><td class="nowrap text-xs text-slate-500"><?= fdatetime($a['created_at']) ?></td><td class="font-medium"><?= e($a['usuario_nombre']) ?></td><td><?= e($a['descripcion']) ?><?php if ($a['cambios']): ?><details class="mt-1"><summary>Ver cambios</summary><?php require __DIR__ . '/_cambios.php'; ?></details><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
</section>
<?php endif; ?>
