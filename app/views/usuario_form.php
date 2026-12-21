<?php $v = fn($k, $d = '') => old($k, $usr[$k] ?? $d); ?>
<form method="post" action="<?= url($usr ? 'usuarios/' . $usr['id'] : 'usuarios/nuevo') ?>" class="card form narrow">
  <?= csrf_field() ?>
  <label>Nombre completo *<input name="nombre" value="<?= e($v('nombre')) ?>" required></label>
  <div class="row">
    <label>Usuario (para ingresar) *<input name="usuario" value="<?= e($v('usuario')) ?>" required pattern="[a-zA-Z0-9._\-]{3,60}" autocomplete="off"></label>
    <label>Correo<input type="email" name="email" value="<?= e($v('email')) ?>"></label>
  </div>
  <div class="row">
    <label>Rol *<select name="rol_id" required><?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>" <?= $v('rol_id') == $r['id'] ? 'selected' : '' ?>><?= e($r['nombre']) ?></option><?php endforeach; ?></select></label>
    <label>Sede<select name="sede_id"><option value="">Todas las sedes</option><?php foreach ($sedes as $s): ?><option value="<?= $s['id'] ?>" <?= $v('sede_id') == $s['id'] ? 'selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?></select></label>
  </div>
  <label><?= $usr ? 'Nueva contraseña (dejar en blanco para no cambiar)' : 'Contraseña *' ?><input type="password" name="password" minlength="8" autocomplete="new-password" <?= $usr ? '' : 'required' ?>></label>
  <label class="check"><input type="checkbox" name="activo" value="1" <?= $v('activo', 1) ? 'checked' : '' ?>> Usuario activo (puede ingresar)</label>
  <p class="hint">Si asigna una sede, el usuario solo verá estudiantes y cobros de esa sede.</p>
  <div class="actions"><button class="btn primary">Guardar</button><a class="btn" href="<?= url('usuarios') ?>">Cancelar</a></div>
</form>
<?php clear_old(); ?>
