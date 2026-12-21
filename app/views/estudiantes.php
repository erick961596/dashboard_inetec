<form class="toolbar" method="get">
  <input type="search" name="buscar" value="<?= e(input('buscar')) ?>" placeholder="Buscar por nombre, cédula, teléfono o correo" class="grow">
  <select name="sede"><option value="">Sede</option><?php foreach ($sedes as $s): ?><option value="<?= $s['id'] ?>" <?= input('sede') == $s['id'] ? 'selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?></select>
  <select name="curso"><option value="">Curso</option><?php foreach ($cursos as $c): ?><option value="<?= $c['id'] ?>" <?= input('curso') == $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?></select>
  <select name="estado"><option value="">Estado</option><?php foreach (['activa' => 'Activa', 'finalizada' => 'Finalizada', 'retirada' => 'Retirada'] as $k => $l): ?><option value="<?= $k ?>" <?= input('estado') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <button class="btn">Filtrar</button>
  <?php if (can('matricula.crear')): ?><a class="btn primary" href="<?= url('matricula/nueva') ?>">＋ Nueva matrícula</a><?php endif; ?>
</form>
<div class="card flush"><table class="tbl">
  <thead><tr><th>Estudiante</th><th>Cédula</th><th>Teléfono</th><th>Curso(s)</th><th>Sede</th><th class="r">Vencido</th></tr></thead>
  <tbody>
  <?php foreach ($lista as $r): ?><tr>
    <td><a href="<?= url('estudiantes/' . $r['id']) ?>"><strong><?= e($r['nombre']) ?></strong></a><br><small class="muted"><?= e($r['email']) ?></small></td>
    <td><?= e($r['cedula']) ?></td><td><?= e($r['telefono1']) ?></td><td><?= e($r['cursos']) ?></td><td><?= e($r['sedes']) ?></td>
    <td class="r"><?= $r['vencido'] > 0 ? '<span class="badge red">' . money($r['vencido']) . '</span>' : '<span class="badge green">Al día</span>' ?></td>
  </tr><?php endforeach; if (!$lista): ?><tr><td colspan="6" class="muted">No hay estudiantes que coincidan.</td></tr><?php endif; ?>
  </tbody></table></div>
<?php require __DIR__ . '/_pager.php'; ?>
