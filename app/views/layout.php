<?php $u = current_user(); $path = '/' . trim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(base_path())), '/');
$nav = [
  ['', 'Panel general', 'dashboard.ver', 'home'],
  ['matricula/nueva', 'Nueva matrícula', 'matricula.crear', 'user-plus'],
  ['estudiantes', 'Estudiantes', 'estudiantes.ver', 'users'],
  ['prospectos', 'Prospectos', 'prospectos.ver', 'sparkles'],
  ['cobros', 'Gestiones de cobro', 'cobros.ver', 'wallet'],
  ['pagos', 'Pagos', 'cobros.ver', 'receipt'],
  ['gestiones', 'Bitácora de gestiones', 'cobros.ver|dashboard.ver', 'notes'],
  ['reportes', 'Reportes Excel', 'reportes.exportar|cobros.ver', 'download'],
  ['auditoria', 'Auditoría', 'auditoria.ver', 'shield'],
];
$adm = [['usuarios', 'Usuarios', 'usuarios.admin', 'user-cog'], ['roles', 'Roles y permisos', 'roles.admin', 'key'],
  ['catalogos', 'Sedes y cursos', 'catalogos.admin', 'building'], ['configuracion', 'Configuración', 'config.admin', 'settings']];
$isActive = fn(string $p) => $p === '' ? $path === '/' : ($path === '/' . $p || str_starts_with($path, '/' . $p . '/') || ($p === 'estudiantes' && str_starts_with($path, '/matriculas')));
$okp = fn($perm) => can_any(...explode('|', $perm));
$link = fn($p, $label, $ico) => '<a href="' . url($p) . '" class="nav-link' . ($isActive($p) ? ' active' : '') . '">' . icon($ico) . '<span>' . e($label) . '</span></a>';
?><!DOCTYPE html>
<html lang="es">
<head>
<title><?= e($title ?? '') ?> · <?= e(setting('institucion_nombre', 'INETEC')) ?></title>
<?php require __DIR__ . '/_head.php'; ?>
</head>
<body class="min-h-screen" x-data="{ nav: false }" @close-nav="nav = false">
<div class="flex min-h-screen">
  <!-- Menú lateral -->
  <div x-show="nav" x-cloak x-transition.opacity class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden" @click="nav = false"></div>
  <aside class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-brand-700 text-white transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
         :class="nav && 'translate-x-0! shadow-2xl'" id="sidebar">
    <a href="<?= url('') ?>" class="m-3 mb-2 flex items-center justify-center rounded-2xl bg-white px-4 py-3 hover:no-underline"><img src="<?= asset('logo.svg') ?>" alt="<?= e(setting('institucion_nombre', 'INETEC')) ?>" class="h-12 w-auto"></a>
    <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-2" id="nav-links">
      <?php foreach ($nav as [$p, $label, $perm, $ico]) if ($okp($perm)) echo $link($p, $label, $ico); ?>
      <?php $admOk = array_filter($adm, fn($a) => can($a[2])); if ($admOk): ?>
        <div class="px-3 pb-1.5 pt-5 text-[10.5px] font-semibold uppercase tracking-[.12em] text-brand-200/70">Administración</div>
        <?php foreach ($admOk as [$p, $label, , $ico]) echo $link($p, $label, $ico); ?>
      <?php endif; ?>
    </nav>
    <div class="m-3 flex items-center gap-3 rounded-2xl bg-white/5 p-3">
      <a href="<?= url('perfil') ?>" class="flex min-w-0 flex-1 items-center gap-3 text-white hover:text-white hover:no-underline">
        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-gold-500 text-xs font-bold text-slate-900"><?= e(iniciales($u['nombre'])) ?></span>
        <span class="min-w-0"><span class="block truncate text-[13px] font-semibold"><?= e($u['nombre']) ?></span><span class="block truncate text-[11px] text-brand-200"><?= e($u['rol_nombre']) ?><?= $u['sede_nombre'] ? ' · ' . e($u['sede_nombre']) : '' ?></span></span>
      </a>
      <form method="post" action="<?= url('logout') ?>" data-turbo="false"><?= csrf_field() ?><button class="rounded-lg p-1.5 text-brand-200 hover:bg-white/10 hover:text-white" title="Salir"><?= icon('logout') ?></button></form>
    </div>
  </aside>

  <main class="min-w-0 flex-1">
    <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-slate-200/70 bg-slate-50/85 px-4 py-3 backdrop-blur lg:px-8 lg:py-4">
      <button type="button" class="btn ghost -ml-1 px-2 lg:hidden" @click="nav = true" aria-label="Menú"><?= icon('menu') ?></button>
      <h1 class="truncate"><?= e($title ?? '') ?></h1>
      <?php if (!empty($subtitle)): ?><span class="hidden truncate text-sm text-slate-500 sm:inline">· <?= e($subtitle) ?></span><?php endif; ?>
      <?php if (can('prospectos.ver')): $avisos = seguimientos_pendientes(0, 8); $nAvisos = count($avisos); ?>
      <div class="relative ml-auto" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
        <button type="button" class="relative rounded-xl p-2 text-slate-500 transition hover:bg-white hover:text-brand-700 hover:shadow-sm" @click="open = !open" title="Seguimientos de prospectos" aria-label="Avisos">
          <?= icon('bell', 'size-5') ?>
          <?php if ($nAvisos): ?><span class="absolute -right-0.5 -top-0.5 flex min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[11px] font-bold leading-5 text-white ring-2 ring-slate-50"><?= $nAvisos >= 8 ? '8+' : $nAvisos ?></span><?php endif; ?>
        </button>
        <div x-show="open" x-cloak x-transition.origin.top.right class="absolute right-0 top-full z-30 mt-2 w-[22rem] max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-lift">
          <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3"><p class="text-sm font-semibold text-slate-900">Seguimientos para hoy</p><a class="text-xs font-medium" href="<?= url('prospectos', ['hoy' => 1]) ?>">Ver todos →</a></div>
          <?php if ($avisos): ?><ul class="max-h-96 divide-y divide-slate-100 overflow-y-auto"><?php foreach ($avisos as $av): [$cuando, $col] = seguimiento_cuando($av); ?>
            <li><a href="<?= url('estudiantes/' . $av['id']) ?>" class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50 hover:no-underline">
              <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-gold-50 text-[11px] font-bold text-gold-700"><?= e(iniciales($av['nombre'])) ?></span>
              <span class="min-w-0 flex-1"><span class="flex items-center justify-between gap-2"><span class="truncate text-sm font-medium text-slate-900"><?= e($av['nombre']) ?></span><span class="badge <?= $col ?> shrink-0"><?= e($cuando) ?></span></span>
                <span class="block truncate text-xs text-slate-500"><?= e(implode(' · ', array_filter([$av['prospecto_condicion'], $av['curso'], $av['telefono1']]))) ?></span></span></a></li>
          <?php endforeach; ?></ul>
          <?php else: ?><p class="px-4 py-6 text-center text-sm text-slate-500">No hay seguimientos pendientes para hoy.</p><?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </header>
    <div class="mx-auto max-w-[1400px] px-4 py-5 lg:px-8 lg:py-6">
      <?= $content ?>
    </div>
  </main>
</div>
<?php require __DIR__ . '/_ui.php'; ?>
</body>
</html>
