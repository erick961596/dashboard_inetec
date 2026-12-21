<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Instalación</title><link rel="stylesheet" href="<?= asset('app.css') ?>"></head>
<body class="login-body">
<form class="login card" method="post" action="<?= url('instalar') ?>">
  <img class="login-logo" src="<?= asset('logo.svg') ?>" alt="INETEC">
  <h1>Instalación</h1>
  <p class="hint">Se crearán las tablas (si no existen) y el primer usuario Administrador.</p>
  <?php foreach (flashes() as [$t, $m]): ?><div class="alert <?= $t === 'ok' ? 'ok' : 'err' ?>"><?= e($m) ?></div><?php endforeach; ?>
  <?= csrf_field() ?>
  <label>Su nombre<input name="nombre" required></label>
  <label>Usuario<input name="usuario" required pattern="[a-zA-Z0-9._\-]{3,60}"></label>
  <label>Correo<input type="email" name="email"></label>
  <label>Contraseña (mínimo 8)<input type="password" name="password" minlength="8" required></label>
  <button class="btn primary block">Instalar</button>
</form>
</body></html>
