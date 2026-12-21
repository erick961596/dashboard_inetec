<form method="post" action="<?= url('matriculas/' . $m['id'] . '/editar') ?>" class="card form" data-matricula-form>
  <?= csrf_field() ?>
  <div class="alert info">Matrícula #<?= $m['id'] ?> de <strong><?= e($e['nombre']) ?></strong> · matriculado el <?= fdate($m['fecha_matricula']) ?></div>
  <?php require __DIR__ . '/_matricula_campos.php'; ?>
  <label>Estado<select name="estado"><?php foreach (['activa' => 'Activa', 'finalizada' => 'Finalizada', 'retirada' => 'Retirada (anula cuotas futuras sin abonos)'] as $k => $l): ?><option value="<?= $k ?>" <?= $m['estado'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
  <p class="hint">Si cambia la mensualidad o sus descuentos, se actualizan las cuotas pendientes que aún no tienen abonos.</p>
  <div class="actions"><button class="btn primary">Guardar cambios</button><a class="btn" href="<?= url('estudiantes/' . $e['id']) ?>">Cancelar</a></div>
</form>
