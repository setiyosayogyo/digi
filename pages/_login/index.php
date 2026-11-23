<?php
/**
 * MODULE : Login / Auth
 * FILE   : index.php  (ROUTER / GERBANG LOGIN)
 *
 * PROCESS FLOW:
 *  1. POST dengan auth_action → login | logout | cp_open | cp_save | cp_cancel
 *     (semua aksi diakhiri redirect 303 ke /digi/ → address bar tetap bersih)
 *  2. Belum login            → tampilkan view_login.php → exit
 *  3. Sudah login            → guard() (idle, UA, status akun, password berubah)
 *  4. Wajib/minta ganti pass → tampilkan view_change_password.php → exit
 *  5. Lolos                  → kembali ke digi/index.php, aplikasi lanjut normal
 *
 * CATATAN:
 *  - $mysqli sudah di-load sebelumnya (koneksi global), sama seperti modul lain.
 *  - Nama variabel $authController dipakai supaya tidak bentrok dengan $controller modul lain.
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;

require_once __DIR__ . '/controller.php';

try {
    $authController = new AuthController($mysqli);

    /*
    |--------------------------------------------------------------------------
    | 1. Aksi POST
    |--------------------------------------------------------------------------
    */
    $authAction = (string)($_POST['auth_action'] ?? '');

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $authAction !== '') {

        if ($authAction === 'login') {
            $authController->login();          // selalu exit
        }

        // aksi lain wajib sudah login + lolos guard
        if (!$authController->isLoggedIn()) {
            auth_redirect();
        }
        $authController->guard();

        switch ($authAction) {
            case 'logout':
                $authController->logout();
                break;
            case 'cp_open':
                $authController->openChangePassword();
                break;
            case 'cp_save':
                $authController->saveChangePassword();
                break;
            case 'cp_cancel':
                $authController->cancelChangePassword();
                break;
        }
        auth_redirect();                        // aksi tidak dikenal
    }

    /*
    |--------------------------------------------------------------------------
    | 2. Belum login
    |--------------------------------------------------------------------------
    */
    if (!$authController->isLoggedIn()) {
        if (auth_is_ajax()) {                   // request AJAX (openPage2) saat sesi habis
            http_response_code(401);
            exit;
        }
        $authController->index();
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | 3. Sudah login → validasi setiap request
    |--------------------------------------------------------------------------
    */
    $authController->guard();

    /*
    |--------------------------------------------------------------------------
    | 4. Ganti password (wajib dari admin / diminta user)
    |--------------------------------------------------------------------------
    */
    if (!empty($_SESSION['auth']['force_cp']) || !empty($_SESSION['auth']['view_cp'])) {
        if (auth_is_ajax()) {
            http_response_code(401);
            exit;
        }
        $authController->changePasswordForm();
        exit;
    }

} catch (Throwable $e) {
    // Detail error hanya ke log server, user hanya lihat pesan umum
    error_log('[AUTH] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    exit('Layanan sedang tidak tersedia. Silakan coba beberapa saat lagi.');
}

unset($authController, $authAction);
// END → kembali ke digi/index.php