<?php $mv = fn($k, $d = '') => old($k, $m[$k] ?? $d); $nueva = empty($m['id']); ?>
<fieldset><legend>Curso</legend>
<div class="row">
  <label class="w2">Curso técnico *<select name="curso_id" required data-curso><option value="">Seleccione…</option>
    <?php foreach ($cursos as $c): ?><option value="<?= $c['id'] ?>" data-duracion="<?= (int)$c['duracion_meses'] ?>" data-matricula="<?= e($c['matricula_base']) ?>" data-mensualidad="<?= e($c['mensualidad_base']) ?>" <?= $mv('curso_id') == $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?>
  </select></label>
  <label>Modalidad *<select name="modalidad" required><?php foreach (modalidades() as $k => $l): ?><option value="<?= $k ?>" <?= $mv('modalidad') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
  <label>Rifa<select name="rifa"><option value="0">No participa</option><option value="1" <?= (string)$mv('rifa') === '1' ? 'selected' : '' ?>>Participa</option></select></label>
  <label x-data="{ r: <?= $mv('referido_por') ? 'true' : 'false' ?> }">Programa de referidos<select name="referido" @change="r = $el.value === '1'"><option value="0">No vino referido</option><option value="1" <?= $mv('referido_por') ? 'selected' : '' ?>>Sí, lo refirió…</option></select>
    <input name="referido_por" value="<?= e($mv('referido_por')) ?>" x-show="r" x-cloak placeholder="Nombre del estudiante o persona" class="mt-1.5"></label>
  <label>Condición *<select name="condicion" required><?php foreach (condiciones_matricula() as $cn): ?><option <?= $mv('condicion', 'REGULAR') === $cn ? 'selected' : '' ?>><?= e($cn) ?></option><?php endforeach; ?></select></label>
  <?php if (!empty($admisiones) || !empty($m['admision_id'])): ?><label>Admisión<select name="admision_id"><option value="">Sin admisión</option><?php foreach ($admisiones as $a): ?><option value="<?= $a['id'] ?>" <?= $mv('admision_id') == $a['id'] ? 'selected' : '' ?>><?= e($a['nombre']) ?> (<?= ($a['frecuencia'] ?? '') === 'cada4' ? 'cada 4 semanas' : 'cobro día ' . (int)$a['dia_cobro'] ?>)</option><?php endforeach; ?></select></label><?php endif; ?>
  <label>Sede *<select name="sede_id" required><?php foreach ($sedes as $s): ?><option value="<?= $s['id'] ?>" <?= $mv('sede_id') == $s['id'] ? 'selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?></select></label>
</div>
</fieldset>
<fieldset><legend>Montos</legend>
<div class="row">
  <label>Matrícula<input name="monto_matricula" value="<?= e($mv('monto_matricula')) ?>" inputmode="decimal" data-money></label>
  <label>Descuento a la matrícula<input name="descuento_matricula" value="<?= e($mv('descuento_matricula', '0')) ?>" inputmode="decimal" data-money></label>
  <label>Mensualidad<input name="mensualidad" value="<?= e($mv('mensualidad')) ?>" inputmode="decimal" data-money></label>
  <label>Descuento a la mensualidad<input name="descuento_mensualidad" value="<?= e($mv('descuento_mensualidad', '0')) ?>" inputmode="decimal" data-money></label>
  <label>Pago de certificados<input name="monto_certificado" value="<?= e($mv('monto_certificado', setting('monto_certificado', '20000'))) ?>" inputmode="decimal" data-money></label>
</div>
<p class="neto" data-neto></p>
<?php if ($nueva): ?>
<div class="row">
  <label>Fecha de matrícula *<input type="date" name="fecha_matricula" value="<?= e($mv('fecha_matricula', date('Y-m-d'))) ?>" required></label>
  <label>Vence la 1.ª mensualidad *<input type="date" name="primer_vencimiento" value="<?= e($mv('primer_vencimiento', date('Y-m-d', strtotime('first day of next month')))) ?>" required></label>
  <label>Cantidad de mensualidades *<input type="number" name="cantidad_cuotas" min="0" max="120" value="<?= e($mv('cantidad_cuotas', '12')) ?>" required></label>
</div>
<p class="hint">El sistema genera automáticamente la cuota de matrícula y las mensualidades con su fecha de vencimiento (mismo día de cada mes).</p>
<?php endif; ?>
<label>Observaciones<textarea name="observaciones" rows="2"><?= e($mv('observaciones')) ?></textarea></label>
</fieldset>
