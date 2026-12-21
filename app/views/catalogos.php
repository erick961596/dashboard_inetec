<div class="grid2">
<section class="card"><h2>Sedes</h2>
  <table class="tbl compact"><tbody><?php foreach ($sedes as $s): ?><tr><td>
    <form method="post" action="<?= url('catalogos/sede') ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>">
      <input name="nombre" value="<?= e($s['nombre']) ?>" required><input name="direccion" value="<?= e($s['direccion']) ?>" placeholder="Dirección">
      <select name="activo"><option value="1">Activa</option><option value="0" <?= $s['activo'] ? '' : 'selected' ?>>Inactiva</option></select><button class="btn sm">Guardar</button></form>
  </td></tr><?php endforeach; ?></tbody></table>
  <form method="post" action="<?= url('catalogos/sede') ?>" class="inline-form mt"><?= csrf_field() ?><input name="nombre" placeholder="Nueva sede" required><input name="direccion" placeholder="Dirección"><button class="btn primary sm">Agregar sede</button></form>
</section>
<section class="card"><h2>Cursos técnicos</h2>
  <p class="hint">Los montos base se sugieren al matricular; se pueden cambiar en cada matrícula.</p>
  <?php foreach ($cursos as $c): ?><form id="curso-<?= $c['id'] ?>" method="post" action="<?= url('catalogos/curso') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"></form><?php endforeach; ?>
  <form id="curso-nuevo" method="post" action="<?= url('catalogos/curso') ?>"><?= csrf_field() ?></form>
  <table class="tbl compact"><thead><tr><th>Nombre</th><th>Meses</th><th>Matrícula</th><th>Mensualidad</th><th></th></tr></thead><tbody><?php foreach ($cursos as $c): $f = 'curso-' . $c['id']; ?><tr>
      <td><input form="<?= $f ?>" name="nombre" value="<?= e($c['nombre']) ?>" required></td><td><input form="<?= $f ?>" name="duracion_meses" value="<?= (int)$c['duracion_meses'] ?>" class="num sm"></td>
      <td><input form="<?= $f ?>" name="matricula_base" value="<?= e($c['matricula_base']) ?>" class="num"></td><td><input form="<?= $f ?>" name="mensualidad_base" value="<?= e($c['mensualidad_base']) ?>" class="num"></td>
      <td class="nowrap"><select form="<?= $f ?>" name="activo"><option value="1">Activo</option><option value="0" <?= $c['activo'] ? '' : 'selected' ?>>Inactivo</option></select><button form="<?= $f ?>" class="btn sm">Guardar</button></td>
  </tr><?php endforeach; ?>
  <tr><td><input form="curso-nuevo" name="nombre" placeholder="Nuevo curso" required></td><td><input form="curso-nuevo" name="duracion_meses" value="12" class="num sm"></td>
    <td><input form="curso-nuevo" name="matricula_base" placeholder="0" class="num"></td><td><input form="curso-nuevo" name="mensualidad_base" placeholder="0" class="num"></td><td><button form="curso-nuevo" class="btn primary sm">Agregar</button></td></tr>
  </tbody></table>
</section>
</div>
