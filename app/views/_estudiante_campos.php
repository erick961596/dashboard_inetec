<?php $v = fn($k) => old($k, $e[$k] ?? ''); ?>
<fieldset><legend>Datos personales</legend>
<div class="row">
  <label class="w2">Nombre completo *<input name="nombre" value="<?= e($v('nombre')) ?>" required maxlength="150"></label>
  <label x-data="cedulaCheck(<?= (int)($e['id'] ?? 0) ?>)">Cédula *<input name="cedula" value="<?= e($v('cedula')) ?>" required maxlength="30" @blur="check($el.value)"><a x-show="existe" x-cloak :href="existe?.url" class="text-xs text-rose-600" x-text="'Ya existe: ' + (existe?.nombre || '')"></a></label>
  <label>Fecha de nacimiento<input type="date" name="fecha_nacimiento" value="<?= e($v('fecha_nacimiento')) ?>"></label>
</div>
<div class="row">
  <label>Teléfono 1 *<input name="telefono1" value="<?= e($v('telefono1')) ?>" required maxlength="30" inputmode="tel"></label>
  <label>Teléfono 2<input name="telefono2" value="<?= e($v('telefono2')) ?>" maxlength="30" inputmode="tel"></label>
  <label class="w2">Correo electrónico <small>(para recordatorios)</small><input type="email" name="email" value="<?= e($v('email')) ?>" maxlength="150"></label>
</div>
</fieldset>
<fieldset><legend>Dirección</legend>
<div class="row">
  <label>Provincia<select name="provincia"><option value="">—</option><?php foreach (provincias() as $p): ?><option <?= $v('provincia') === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?></select></label>
  <label>Cantón<input name="canton" value="<?= e($v('canton')) ?>" maxlength="80"></label>
  <label>Distrito<input name="distrito" value="<?= e($v('distrito')) ?>" maxlength="80"></label>
</div>
<label>Dirección exacta<textarea name="direccion" rows="2" maxlength="255"><?= e($v('direccion')) ?></textarea></label>
</fieldset>
