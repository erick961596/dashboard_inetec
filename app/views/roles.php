<form method="post" action="<?= url('roles') ?>" class="card flush form">
  <?= csrf_field() ?>
  <div class="scroll"><table class="tbl matrix">
    <thead><tr><th>Permiso</th><?php foreach ($roles as $r): ?><th class="c"><?= e($r['nombre']) ?><br><small class="muted"><?= (int)$r['usuarios'] ?> usuario(s)</small><input type="hidden" name="roles_enviados[<?= $r['id'] ?>]" value="1"></th><?php endforeach; ?></tr></thead>
    <tbody><?php $g = null; foreach ($permisos as $p): if ($g !== $p['grupo']): $g = $p['grupo']; ?><tr class="group"><td colspan="<?= count($roles) + 1 ?>"><?= e($g) ?></td></tr><?php endif; ?>
      <tr><td><?= e($p['descripcion']) ?> <small class="muted"><?= e($p['clave']) ?></small></td>
      <?php foreach ($roles as $r): ?><td class="c"><input type="checkbox" name="p[<?= $r['id'] ?>][<?= $p['id'] ?>]" value="1" <?= isset($rp[$r['id']][$p['id']]) ? 'checked' : '' ?> <?= $r['id'] == 1 ? 'disabled checked' : '' ?>></td><?php endforeach; ?></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <div class="actions pad"><label>Crear rol nuevo<input name="nuevo_rol" placeholder="Ej.: Supervisor de cobros"></label><button class="btn primary">Guardar permisos</button></div>
  <p class="hint pad">El rol Administrador siempre conserva todos los permisos.</p>
</form>
