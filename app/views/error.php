<?php if (!current_user()): ?><!DOCTYPE html><html lang="es"><head><title><?= e($title) ?></title><?php require __DIR__ . '/_head.php'; ?></head><body class="flex min-h-screen items-center justify-center p-4"><div class="card max-w-md text-center"><h1><?= e($title) ?></h1><p class="my-3 text-slate-500"><?= e($msg) ?></p><a class="btn primary" href="<?= url('login') ?>">Ir al inicio</a></div></body></html><?php return; endif; ?>
<div class="card mx-auto max-w-lg py-12 text-center">
  <div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-gold-50 text-gold-600"><?= icon('alert', 'size-6') ?></div>
  <h2 class="justify-center text-lg"><?= (int)$code ?> · <?= e($title) ?></h2>
  <p class="mb-5 text-slate-500"><?= e($msg) ?></p><a class="btn" href="<?= url('') ?>">Volver al inicio</a>
</div>
