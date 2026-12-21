<form method="post" action="<?= url('pagos/nuevo') ?>" enctype="multipart/form-data" x-data="pagoForm" @input="calc()" @change="calc()" class="grid gap-5 xl:grid-cols-[1fr_340px]">
  <?= csrf_field() ?><input type="hidden" name="estudiante_id" value="<?= $e['id'] ?>">
  <div class="min-w-0 space-y-5">
    <div class="card flex items-center gap-3 p-4">
      <span class="flex size-10 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-700"><?= e(iniciales($e['nombre'])) ?></span>
      <div class="flex-1"><p class="font-semibold"><?= e($e['nombre']) ?></p><p class="text-xs text-slate-500"><?= e($e['cedula']) ?></p></div>
      <a class="btn sm" href="<?= url('estudiantes/' . $e['id']) ?>">Ver ficha</a>
    </div>
    <?php if (!$cuotas): ?><div class="card py-12 text-center text-slate-500">Este estudiante no tiene cuotas pendientes.</div><?php else: ?>
    <section class="card flush">
      <div class="px-5 pt-5"><h2 class="mb-1">1. Elija las cuotas que paga</h2><p class="hint">Puede abonar parcialmente cambiando el monto. Si rebaja o perdona el interés queda registrado en la auditoría.</p></div>
      <div class="scroll"><table class="tbl compact">
        <thead><tr><th></th><th>Cuota</th><th>Vence</th><th class="r">Saldo</th><th class="r">Abono</th><th class="r">Interés</th></tr></thead>
        <tbody><?php $oldSel = array_map('intval', (array)old('cuotas', [])); foreach ($cuotas as $c): $chk = $oldSel ? in_array((int)$c['id'], $oldSel, true) : ($sel ? $sel === (int)$c['id'] : $c['dias'] > 0); ?>
        <tr data-row class="cursor-pointer" @click="if (!['INPUT'].includes($event.target.tagName)) { const k = $el.querySelector('[data-cuota]'); k.checked = !k.checked; calc(); }">
          <td><input type="checkbox" name="cuotas[]" value="<?= $c['id'] ?>" <?= $chk ? 'checked' : '' ?> data-cuota></td>
          <td><span class="font-medium"><?= e($c['concepto']) ?></span><div class="text-xs text-slate-500"><?= e($c['curso']) ?></div></td>
          <td class="tabular-nums"><?= fdate($c['fecha_vencimiento']) ?><?= $c['dias'] ? '<div><span class="badge red">' . $c['dias'] . ' días</span></div>' : '' ?></td>
          <td class="r tabular-nums"><?= money($c['saldo']) ?></td>
          <td class="r"><input name="monto[<?= $c['id'] ?>]" value="<?= e(old('monto', [])[$c['id']] ?? number_format($c['saldo'], 2, '.', '')) ?>" inputmode="decimal" class="num ml-auto" data-sum></td>
          <td class="r"><input name="interes[<?= $c['id'] ?>]" value="<?= e(old('interes', [])[$c['id']] ?? number_format($c['interes'], 2, '.', '')) ?>" inputmode="decimal" class="num ml-auto" data-sum><?php if ($c['interes'] > 0): ?><div class="mt-0.5 text-[11px] text-slate-500">calculado <?= money($c['interes']) ?></div><?php endif; ?></td>
        </tr><?php endforeach; ?></tbody>
      </table></div>
    </section>
    <section class="card form">
      <h2>2. Datos del pago</h2>
      <div class="row">
        <label>Fecha del pago *<input type="date" name="fecha_pago" value="<?= e(old('fecha_pago', date('Y-m-d'))) ?>" max="<?= date('Y-m-d') ?>" required></label>
        <label>Método *<select name="metodo" required x-model="metodo" x-init="metodo = $el.value"><?php foreach (metodos_pago() as $mp): ?><option <?= old('metodo') === $mp ? 'selected' : '' ?>><?= e($mp) ?></option><?php endforeach; ?></select></label>
        <label>N.º de referencia<input name="referencia" value="<?= e(old('referencia')) ?>" maxlength="120" placeholder="Ej.: número de SINPE"></label>
      </div>
      <div x-data="{ name: '', drag: false }" class="mb-3">
        <p class="mb-1.5 text-[13px] font-medium text-slate-700">Comprobante <?php if (setting('comprobante_obligatorio', '1') === '1'): ?><span class="font-normal text-slate-500" x-text="metodo === 'Efectivo' ? '(opcional en efectivo)' : '(obligatorio)'"></span><?php endif; ?></p>
        <label class="flex! cursor-pointer flex-col! items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-4 py-6 text-center transition" :class="drag ? 'border-brand-500 bg-brand-50' : (name ? 'border-emerald-300 bg-emerald-50/50' : 'border-slate-200 hover:border-brand-300 hover:bg-slate-50')"
               @dragover.prevent="drag = true" @dragleave="drag = false" @drop="drag = false">
          <input type="file" name="comprobante" accept="image/*,application/pdf" class="sr-only" @change="name = $event.target.files[0]?.name || ''">
          <span class="flex size-10 items-center justify-center rounded-full" :class="name ? 'bg-emerald-500 text-white' : 'bg-brand-50 text-brand-600'"><?= icon('file', 'size-5') ?></span>
          <span class="text-sm font-medium text-slate-700" x-text="name || 'Toque para adjuntar la foto o PDF del comprobante'"></span>
          <span class="text-xs font-normal text-slate-500">JPG, PNG, WEBP, HEIC o PDF · máximo 8 MB</span>
        </label>
      </div>
      <label>Observaciones<input name="observaciones" value="<?= e(old('observaciones')) ?>" maxlength="255"></label>
    </section>
    <?php endif; ?>
  </div>
  <?php if ($cuotas): ?>
  <aside>
    <div class="card sticky top-24">
      <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total a registrar</p>
      <p class="mt-1 text-3xl font-semibold tracking-tight tabular-nums text-slate-900" x-text="money(total)"></p>
      <p class="mt-1 text-xs text-slate-500">Incluye abonos e intereses de las cuotas marcadas.</p>
      <button class="btn primary lg w-full mt-5" :disabled="total <= 0"><?= icon('check', 'size-4') ?>Registrar pago</button>
      <a class="btn ghost w-full mt-2" href="<?= url('estudiantes/' . $e['id']) ?>">Cancelar</a>
    </div>
  </aside>
  <?php endif; ?>
</form>
<?php clear_old(); ?>
