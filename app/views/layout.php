<?php $u = current_user(); $path = '/' . trim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(base_path())), '/');
$nav = [
  ['', 'Panel general', 'dashboard.ver', '▦'],
  ['matricula/nueva', 'Nueva matrícula', 'matricula.crear', '＋'],
  ['estudiantes', 'Estudiantes', 'estudiantes.ver', '☰'],
  ['cobros', 'Gestiones de cobro', 'cobros.ver', '₡'],
  ['pagos', 'Pagos', 'cobros.ver', '✓'],
  ['gestiones', 'Bitácora de gestiones', 'cobros.ver|dashboard.ver', '✎'],
  ['reportes', 'Reportes Excel', 'reportes.exportar|cobros.ver', '⇩'],
  ['auditoria', 'Auditoría', 'auditoria.ver', '⌕'],
];
$adm = [
  ['usuarios', 'Usuarios', 'usuarios.admin'], ['roles', 'Roles y permisos', 'roles.admin'],
  ['catalogos', 'Sedes y cursos', 'catalogos.admin'], ['configuracion', 'Configuración', 'config.admin'],
];
$active = function (string $p) use ($path) { return ($p === '' ? $path === '/' : str_starts_with($path, '/' . $p)) ? ' class="active"' : ''; };
$okp = fn($perm) => can_any(...explode('|', $perm));
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? '') ?> · <?= e(setting('institucion_nombre', 'INETEC')) ?></title>
<link rel="icon" href="<?= asset('logo.svg') ?>">
<link rel="stylesheet" href="<?= asset('app.css') ?>">
</head>
<body>
<div class="shell">
  <aside class="side" id="side">
    <a class="brand" href="<?= url('') ?>"><img src="<?= asset('logo.svg') ?>" alt="<?= e(setting('institucion_nombre', 'INETEC')) ?>"></a>
    <nav>
      <?php foreach ($nav as [$p, $label, $perm, $ico]) if ($okp($perm)): ?>
        <a href="<?= url($p) ?>"<?= $active($p) ?>><span class="ico"><?= $ico ?></span><?= e($label) ?></a>
      <?php endif; ?>
      <?php $admOk = array_filter($adm, fn($a) => can($a[2])); if ($admOk): ?>
        <div class="nav-sep">Administración</div>
        <?php foreach ($admOk as [$p, $label]): ?><a href="<?= url($p) ?>"<?= $active($p) ?>><span class="ico">⚙</span><?= e($label) ?></a><?php endforeach; ?>
      <?php endif; ?>
    </nav>
    <div class="side-user">
      <a href="<?= url('perfil') ?>"><strong><?= e($u['nombre']) ?></strong><small><?= e($u['rol_nombre']) ?><?= $u['sede_nombre'] ? ' · ' . e($u['sede_nombre']) : '' ?></small></a>
      <form method="post" action="<?= url('logout') ?>"><?= csrf_field() ?><button class="link">Salir</button></form>
    </div>
  </aside>
  <main class="main">
    <header class="top"><button class="menu-btn" type="button" data-toggle="side" aria-label="Menú">☰</button><h1><?= e($title ?? '') ?></h1></header>
    <?php foreach (flashes() as [$t, $m]): ?><div class="alert <?= $t === 'ok' ? 'ok' : 'err' ?>"><?= e($m) ?></div><?php endforeach; ?>
    <?= $content ?>
  </main>
</div>
<script>window.APP = {base: <?= json_encode(base_path()) ?>, csrf: <?= json_encode(csrf_token()) ?>};</script>
<script src="<?= asset('app.js') ?>"></script>
</body>
</html>
