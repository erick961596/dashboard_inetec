<!DOCTYPE html>
<html lang="es"><head><title>Ingresar · <?= e(setting('institucion_nombre', 'INETEC')) ?></title><?php require __DIR__ . '/_head.php'; ?></head>
<body class="min-h-screen bg-brand-700">
<div class="relative flex min-h-screen items-center justify-center overflow-hidden px-4">
  <div class="pointer-events-none absolute -left-32 -top-32 size-[28rem] rounded-full bg-brand-500/40 blur-3xl"></div>
  <div class="pointer-events-none absolute -bottom-40 -right-24 size-[30rem] rounded-full bg-gold-500/20 blur-3xl"></div>
  <form class="relative w-full max-w-sm rounded-3xl bg-white p-8 shadow-2xl" method="post" action="<?= url('login') ?>" data-turbo="false">
    <img class="mx-auto h-20 w-auto" src="<?= asset('logo.svg') ?>" alt="<?= e(setting('institucion_nombre', 'INETEC')) ?>">
    <h1 class="mt-5 text-center text-lg">Bienvenido</h1>
    <p class="mb-6 text-center text-sm text-slate-500">Ingrese con su usuario del sistema</p>
    <?php foreach (flashes() as [$t, $m]): ?><div class="alert <?= $t === 'ok' ? 'ok' : 'err' ?>"><?= e($m) ?></div><?php endforeach; ?>
    <?= csrf_field() ?>
    <label class="field">Usuario<input name="usuario" autocomplete="username" required autofocus></label>
    <label class="field">Contraseña<input type="password" name="password" autocomplete="current-password" required></label>
    <button class="btn primary lg w-full mt-2">Ingresar</button>
  </form>
</div>
</body></html>
