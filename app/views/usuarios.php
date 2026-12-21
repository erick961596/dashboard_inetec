<div class="head-actions"><a class="btn primary" href="<?= url('usuarios/nuevo') ?>">＋ Nuevo usuario</a></div>
<div class="card flush"><table class="tbl">
  <thead><tr><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Sede</th><th>Último acceso</th><th>Estado</th></tr></thead>
  <tbody><?php foreach ($lista as $x): ?><tr>
    <td><a href="<?= url('usuarios/' . $x['id']) ?>"><strong><?= e($x['nombre']) ?></strong></a><br><small class="muted"><?= e($x['email']) ?></small></td>
    <td><?= e($x['usuario']) ?></td><td><?= e($x['rol']) ?></td><td><?= e($x['sede'] ?? 'Todas') ?></td><td><small><?= fdatetime($x['ultimo_acceso']) ?: 'Nunca' ?></small></td>
    <td><span class="badge <?= $x['activo'] ? 'green' : 'gray' ?>"><?= $x['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
  </tr><?php endforeach; ?></tbody>
</table></div>
