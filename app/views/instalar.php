<!DOCTYPE html>
<html lang="es"><head><title>Instalación</title><?php require __DIR__ . '/_head.php'; ?></head>
<body class="min-h-screen bg-brand-700">
<div class="flex min-h-screen items-center justify-center px-4">
<form class="w-full max-w-sm rounded-3xl bg-white p-8 shadow-2xl" method="post" action="<?= url('instalar') ?>" data-turbo="false">
  <img class="mx-auto h-16 w-auto" src="<?= asset('logo.svg') ?>" alt="INETEC">
  <h1 class="mt-5 text-center text-lg">Instalación</h1>
  <p class="mb-5 text-center text-sm text-slate-500">Se crearán las tablas (si no existen) y el primer usuario Administrador.</p>
  <?php foreach (flashes() as [$t, $m]): ?><div class="alert <?= $t === 'ok' ? 'ok' : 'err' ?>"><?= e($m) ?></div><?php endforeach; ?>
  <?= csrf_field() ?>
  <label class="field">Su nombre<input name="nombre" required></label>
  <label class="field">Usuario<input name="usuario" required pattern="[a-zA-Z0-9._\-]{3,60}"></label>
  <label class="field">Correo<input type="email" name="email"></label>
  <label class="field">Contraseña (mínimo 8)<input type="password" name="password" minlength="8" required></label>
  <button class="btn primary lg w-full mt-2">Instalar</button>
</form></div>
</body></html>
