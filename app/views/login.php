<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ingresar · <?= e(setting('institucion_nombre', 'INETEC')) ?></title>
<link rel="icon" href="<?= asset('logo.svg') ?>"><link rel="stylesheet" href="<?= asset('app.css') ?>"></head>
<body class="login-body">
<form class="login card" method="post" action="<?= url('login') ?>">
  <img class="login-logo" src="<?= asset('logo.svg') ?>" alt="<?= e(setting('institucion_nombre', 'INETEC')) ?>">
  <h1>Ingresar al sistema</h1>
  <?php foreach (flashes() as [$t, $m]): ?><div class="alert <?= $t === 'ok' ? 'ok' : 'err' ?>"><?= e($m) ?></div><?php endforeach; ?>
  <?= csrf_field() ?>
  <label>Usuario<input name="usuario" autocomplete="username" required autofocus></label>
  <label>Contraseña<input type="password" name="password" autocomplete="current-password" required></label>
  <button class="btn primary block">Ingresar</button>
</form>
</body></html>
