<?php
/*
MODUL BASIC
Setiyo Sayogyo
setiyosayogyo@gmail.com
BWI, October 2025
*/

// ===== ERROR LOG (di luar htdocs) =====
if (in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    ini_set('display_errors', '1');                        // tampil di layar HANYA untuk akses localhost
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}
$logDir = 'C:/Temp/xampp/logs/digi';
if (!is_dir($logDir)) @mkdir($logDir, 0750, true);
ini_set('log_errors', '1');
ini_set('error_log', $logDir . '/php_error_' . date('Y-m') . '.log');
unset($logDir);

define('DIGI_APP', true);                                  // [1] penanda entry point resmi
require_once __DIR__ . '/pages/_login/bootstrap.php';      // [2] session + security header

include __DIR__ . '/system/conn.php';                      //     koneksi $mysqli existing

require_once __DIR__ . '/pages/_login/index.php';          // [3] gerbang login

require_once __DIR__ . '/system/profile.php';              // [4] foto profil
app_handle_foto_upload();                                  //     AJAX → JSON → exit

require_once __DIR__ . '/system/app.php';                  // [5] module resolver
app_handle_nav($mysqli);                                   //     non-AJAX → PRG
app_handle_load($mysqli);                                  //     AJAX load modul → HTML → exit
app_handle_action($mysqli);                                //     AJAX aksi modul → JSON → exit

$app        = app_resolve($mysqli);
$title      = $app['title'];
$nav        = $app['nav'];
$sidebar    = $app['sidebar'];
$content    = $app['content'];
$appModules = $app['modules'];                             // dipakai menu/sidebar.php
$layoutKey  = app_layout_key($app);
unset($app);

require __DIR__ . '/dist/view.php';