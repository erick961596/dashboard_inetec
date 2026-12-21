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

<section class="card mt-5">
  <h2><?= icon('calendar', 'size-4 text-brand-600') ?>Admisiones</h2>
  <p class="hint">Una admisión es un grupo que empieza en una fecha. Todos los matriculados en ella pagan juntos: cada 4 semanas a partir de la fecha de inicio, o el mismo día de cada mes. Puede ser para un curso y sede en particular o general (vacío = aplica a todos).</p>
  <?php $fa = fn($a) => 'adm-' . ($a['id'] ?? 'nueva'); foreach (array_merge($admisiones, [['id' => null]]) as $a): ?><form id="<?= $fa($a) ?>" method="post" action="<?= url('catalogos/admision') ?>"><?= csrf_field() ?><?php if ($a['id']): ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><?php endif; ?></form><?php endforeach; ?>
  <div class="scroll"><table class="tbl compact">
    <thead><tr><th>Nombre</th><th>Fecha de inicio</th><th>Cobro</th><th>Día (si es mensual)</th><th>Curso</th><th>Sede</th><th class="r">Matrículas</th><th></th></tr></thead>
    <tbody>
    <?php foreach (array_merge($admisiones, [['id' => null, 'nombre' => '', 'fecha_inicio' => '', 'dia_cobro' => setting('dia_cobro_general', '1') ?: 1, 'frecuencia' => 'cada4', 'curso_id' => null, 'sede_id' => null, 'activo' => 1, 'matriculas' => '']]) as $a): $f = $fa($a); ?>
    <tr class="<?= $a['id'] && !$a['activo'] ? 'opacity-50' : '' ?>">
      <td><input form="<?= $f ?>" name="nombre" value="<?= e($a['nombre']) ?>" placeholder="<?= $a['id'] ? '' : 'Ej.: Admisión Febrero 2027' ?>"></td>
      <td><input form="<?= $f ?>" type="date" name="fecha_inicio" value="<?= e($a['fecha_inicio']) ?>" required></td>
      <td><select form="<?= $f ?>" name="frecuencia"><?php foreach (frecuencias() as $k => $l): ?><option value="<?= $k ?>" <?= ($a['frecuencia'] ?? 'cada4') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></td>
      <td><input form="<?= $f ?>" type="number" min="1" max="28" name="dia_cobro" value="<?= (int)$a['dia_cobro'] ?>" class="num sm"></td>
      <td><select form="<?= $f ?>" name="curso_id"><option value="">Todos</option><?php foreach ($cursos as $c) if ($c['activo'] || $c['id'] == $a['curso_id']): ?><option value="<?= $c['id'] ?>" <?= $a['curso_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endif; ?></select></td>
      <td><select form="<?= $f ?>" name="sede_id"><option value="">Todas</option><?php foreach ($sedes as $s): ?><option value="<?= $s['id'] ?>" <?= $a['sede_id'] == $s['id'] ? 'selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?></select></td>
      <td class="r"><?= $a['id'] ? (int)$a['matriculas'] : '' ?></td>
      <td class="nowrap"><?php if ($a['id']): ?><select form="<?= $f ?>" name="activo" class="w-auto!"><option value="1">Activa</option><option value="0" <?= $a['activo'] ? '' : 'selected' ?>>Cerrada</option></select><button form="<?= $f ?>" class="btn sm">Guardar</button><?php else: ?><button form="<?= $f ?>" class="btn primary sm"><?= icon('plus', 'size-3.5') ?>Agregar</button><?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
