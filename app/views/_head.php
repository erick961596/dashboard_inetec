<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="app-base" content="<?= e(base_path()) ?>">
<meta name="app-moneda" content="<?= e(setting('moneda', '₡')) ?>">
<meta name="turbo-cache-control" content="no-preview">
<meta name="turbo-prefetch" content="true">
<meta name="theme-color" content="#004e58">
<link rel="icon" href="<?= asset('logo.svg') ?>">
<link rel="preload" href="<?= url('assets/dist/fonts/inter-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('dist/app.css') ?>" data-turbo-track="reload">
<script src="<?= asset('dist/app.js') ?>" defer data-turbo-track="reload"></script>
