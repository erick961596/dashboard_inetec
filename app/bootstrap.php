<?php
declare(strict_types=1);

if (defined('APP_ROOT')) return;
define('APP_ROOT', dirname(__DIR__));
define('STORAGE', APP_ROOT . '/storage');

$cfgFile = APP_ROOT . '/config.php';
if (!is_file($cfgFile)) {
    http_response_code(500);
    exit('Falta config.php. Copie config.sample.php como config.php y complete los datos.');
}
$GLOBALS['CFG'] = require $cfgFile;
date_default_timezone_set($GLOBALS['CFG']['timezone'] ?? 'America/Costa_Rica');
if (!empty($GLOBALS['CFG']['debug'])) { ini_set('display_errors', '1'); error_reporting(E_ALL); }
else { ini_set('display_errors', '0'); }

require __DIR__ . '/lib/helpers.php';
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/finanzas.php';
require __DIR__ . '/lib/mailer.php';
require __DIR__ . '/lib/xlsx.php';
require __DIR__ . '/lib/migraciones.php';
