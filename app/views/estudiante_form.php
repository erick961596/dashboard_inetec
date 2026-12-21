<form method="post" action="<?= url('estudiantes/' . $e['id'] . '/editar') ?>" class="card form">
  <?= csrf_field() ?>
  <?php require __DIR__ . '/_estudiante_campos.php'; ?>
  <p class="hint">Cada cambio queda registrado en la auditoría con su usuario, fecha y hora.</p>
  <div class="actions"><button class="btn primary">Guardar cambios</button><a class="btn" href="<?= url('estudiantes/' . $e['id']) ?>">Cancelar</a></div>
</form>
<?php clear_old(); ?>
