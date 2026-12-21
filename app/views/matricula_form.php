<form method="post" action="<?= url('matricula/nueva') ?>" class="card form" data-matricula-form>
  <?= csrf_field() ?>
  <?php if ($est): ?>
    <input type="hidden" name="estudiante_id" value="<?= $est['id'] ?>">
    <div class="alert info">Nueva matrícula para <strong><?= e($est['nombre']) ?></strong> (<?= e($est['cedula']) ?>). <a href="<?= url('estudiantes/' . $est['id']) ?>">Ver ficha</a></div>
  <?php else: $e = []; require __DIR__ . '/_estudiante_campos.php'; endif; ?>
  <?php $m = []; require __DIR__ . '/_matricula_campos.php'; ?>
  <fieldset><legend>Gestión (opcional)</legend>
    <div class="row"><label>Canal<select name="gestion_canal"><?php foreach (canales_gestion() as $c): ?><option <?= $c === 'Presencial' ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></label>
    <label class="w3">¿Qué se habló con el estudiante?<textarea name="gestion_nota" rows="2" placeholder="Se guarda con fecha, hora y su usuario"><?= e(old('gestion_nota')) ?></textarea></label></div>
  </fieldset>
  <div class="actions"><button class="btn primary">Guardar matrícula</button><a class="btn" href="<?= url('estudiantes') ?>">Cancelar</a></div>
</form>
<?php clear_old(); ?>
