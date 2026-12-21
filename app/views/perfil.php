<form method="post" action="<?= url('perfil') ?>" class="card form narrow">
  <?= csrf_field() ?>
  <p><strong><?= e($u['nombre']) ?></strong> · <?= e($u['usuario']) ?> · <?= e($u['rol_nombre']) ?></p>
  <h2>Cambiar contraseña</h2>
  <label>Contraseña actual<input type="password" name="actual" required autocomplete="current-password"></label>
  <label>Nueva contraseña (mínimo 8)<input type="password" name="nueva" minlength="8" required autocomplete="new-password"></label>
  <label>Confirmar nueva contraseña<input type="password" name="confirmar" minlength="8" required autocomplete="new-password"></label>
  <div class="actions"><button class="btn primary">Guardar</button></div>
</form>
