<form method="post" action="<?= url('pagos/nuevo') ?>" enctype="multipart/form-data" class="card form" data-pago-form>
  <?= csrf_field() ?><input type="hidden" name="estudiante_id" value="<?= $e['id'] ?>">
  <div class="alert info">Pago de <strong><?= e($e['nombre']) ?></strong> (<?= e($e['cedula']) ?>) · <a href="<?= url('estudiantes/' . $e['id']) ?>">Ver ficha</a></div>
  <?php if (!$cuotas): ?><p class="muted">Este estudiante no tiene cuotas pendientes.</p><?php else: ?>
  <fieldset><legend>Cuotas a pagar</legend>
  <div class="scroll"><table class="tbl compact">
    <thead><tr><th></th><th>Cuota</th><th>Curso</th><th>Vence</th><th class="r">Saldo</th><th class="r">Atraso</th><th>Abono</th><th>Interés moratorio</th></tr></thead>
    <tbody><?php $oldSel = array_map('intval', (array)old('cuotas', [])); foreach ($cuotas as $c): $chk = $oldSel ? in_array((int)$c['id'], $oldSel, true) : ($sel ? $sel === (int)$c['id'] : $c['dias'] > 0); ?><tr class="<?= $c['dias'] > 0 ? 'late' : '' ?>">
      <td><input type="checkbox" name="cuotas[]" value="<?= $c['id'] ?>" <?= $chk ? 'checked' : '' ?> data-cuota></td>
      <td><?= e($c['concepto']) ?></td><td><small><?= e($c['curso']) ?></small></td><td><?= fdate($c['fecha_vencimiento']) ?></td>
      <td class="r"><?= money($c['saldo']) ?></td><td class="r"><?= $c['dias'] ? $c['dias'] . ' d' : '' ?></td>
      <td><input name="monto[<?= $c['id'] ?>]" value="<?= e(old('monto', [])[$c['id']] ?? number_format($c['saldo'], 2, '.', '')) ?>" inputmode="decimal" class="num" data-sum></td>
      <td><input name="interes[<?= $c['id'] ?>]" value="<?= e(old('interes', [])[$c['id']] ?? number_format($c['interes'], 2, '.', '')) ?>" inputmode="decimal" class="num" data-sum><?php if ($c['interes'] > 0): ?><br><small class="muted">calculado <?= money($c['interes']) ?></small><?php endif; ?></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>
  <p class="total-line">Total a registrar: <strong data-total>—</strong></p>
  <p class="hint">Puede abonar parcialmente. Si rebaja o perdona el interés, queda registrado en la auditoría.</p>
  </fieldset>
  <fieldset><legend>Datos del pago</legend>
  <div class="row">
    <label>Fecha del pago *<input type="date" name="fecha_pago" value="<?= e(old('fecha_pago', date('Y-m-d'))) ?>" max="<?= date('Y-m-d') ?>" required></label>
    <label>Método *<select name="metodo" required data-metodo><?php foreach (metodos_pago() as $mp): ?><option <?= old('metodo') === $mp ? 'selected' : '' ?>><?= e($mp) ?></option><?php endforeach; ?></select></label>
    <label>N.º de referencia / comprobante<input name="referencia" value="<?= e(old('referencia')) ?>" maxlength="120"></label>
  </div>
  <label>Comprobante de pago <?= setting('comprobante_obligatorio', '1') === '1' ? '<span data-req>* (obligatorio salvo efectivo)</span>' : '' ?>
    <input type="file" name="comprobante" accept="image/*,application/pdf"></label>
  <p class="hint">Imagen (JPG, PNG, WEBP, HEIC) o PDF de hasta 8 MB. Se guarda en el servidor y solo usuarios autorizados lo pueden ver.</p>
  <label>Observaciones<input name="observaciones" value="<?= e(old('observaciones')) ?>" maxlength="255"></label>
  </fieldset>
  <div class="actions"><button class="btn primary">Registrar pago</button><a class="btn" href="<?= url('estudiantes/' . $e['id']) ?>">Cancelar</a></div>
  <?php endif; ?>
</form>
<?php clear_old(); ?>
