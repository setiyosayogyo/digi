<?php
/**
 * MODULE : Login / Auth
 * FILE   : controller.php
 * TABLE  : tm_users
 *
 * ✅ ATURAN KERAS:
 * - NO query SQL di controller (semua lewat model)
 * - Controller = FLOW saja (validasi + routing view)
 * - Semua aksi POST: cek CSRF → proses → redirect 303 (PRG)
 *
 * METHOD:
 *   index()                 -> form login
 *   login()                 -> proses login (POST)
 *   guard()                 -> validasi sesi tiap request
 *   logout()                -> keluar (POST + CSRF)
 *   openChangePassword()    -> buka form ganti password (POST)
 *   changePasswordForm()    -> tampilkan form ganti password
 *   saveChangePassword()    -> simpan password baru (POST)
 *   cancelChangePassword()  -> batal ganti password (POST)
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;

require_once __DIR__ . '/model.php';

class AuthController
{
    private $mysqli;
    private $model;

    public function __construct($mysqli)
    {
        if (!isset($mysqli) || !($mysqli instanceof mysqli) || $mysqli->connect_errno) {
            error_log('[AUTH] koneksi $mysqli tidak tersedia');
            http_response_code(500);
            exit('Layanan sedang tidak tersedia.');
        }
        $this->mysqli = $mysqli;
        $this->model  = new AuthModel($this->mysqli);
    }

    public function isLoggedIn(): bool
    {
        return !empty($_SESSION['auth']['user_id']);
    }

    /* =================================================================
     | 1. INDEX / FORM LOGIN
     ================================================================= */
    public function index()
    {
        $err       = auth_flash('err');
        $msg       = auth_flash('msg');
        $old       = auth_flash('old');
        $pageTitle = 'Login';
        $cspNonce  = $this->sendCsp();
        require __DIR__ . '/view_login.php';
    }

    /* =================================================================
     | 2. PROSES LOGIN (POST)
     ================================================================= */
    public function login()
    {
        if ($this->isLoggedIn()) {
            auth_redirect();
        }
        if (!auth_csrf_valid()) {
            auth_flash('err', 'Sesi form kedaluwarsa. Silakan coba lagi.');
            auth_redirect();
        }

        $login = trim((string)($_POST['username'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        auth_flash('old', mb_substr($login, 0, 255));

        if ($login === '' || $pass === '' || mb_strlen($login) > 255 || strlen($pass) > 255) {
            auth_flash('err', 'Username dan password wajib diisi.');
            auth_redirect();
        }

        $u = $this->model->findUserForLogin($login);

        // -- verifikasi password SELALU jalan (waktu respon sama walau user tidak ada)
        if ($u && !empty($u['password'])) {
            $ok = password_verify($pass, $u['password']);
        } else {
            password_verify($pass, AUTH_DUMMY_HASH);
            $ok = false;
        }

        // -- akun terkunci: info kunci HANYA ditampilkan jika password benar
        if ($u && (int)$u['is_locked'] === 1) {
            $this->logAuth('LOCKED', $login);
            auth_flash('err', $ok
                ? 'Akun terkunci sementara. Coba lagi dalam ' . (int)$u['lock_min'] . ' menit.'
                : 'Username atau password salah.');
            auth_redirect();
        }

        // -- password salah
        if (!$ok) {
            if ($u) {
                $this->model->registerFailedLogin((int)$u['id'], AUTH_MAX_FAIL, AUTH_LOCK_MINUTES);
            }
            $this->logAuth('FAIL', $login);
            auth_flash('err', 'Username atau password salah.');
            auth_redirect();
        }

        // -- status dicek SETELAH password benar (status tidak bocor ke orang lain)
        if ($u['status'] !== 'active') {
            $this->logAuth('INACTIVE', $login);
            auth_flash('err', 'Akun tidak aktif. Hubungi administrator.');
            auth_redirect();
        }

        // -- SUKSES
        $now     = $this->model->getDbNow();     // jam DB, hindari selisih timezone PHP vs MySQL
        $newHash = password_needs_rehash($u['password'], PASSWORD_DEFAULT)
                 ? password_hash($pass, PASSWORD_DEFAULT)
                 : null;
        $this->model->registerSuccessLogin((int)$u['id'], $now, $newHash);

        // -- session baru, buang semua data pra-login (anti session fixation)
        session_regenerate_id(true);
        $_SESSION = [];
        $_SESSION['menu'] = ['modul' => 'home', 'selected_menu' => 'xxx'];   // sesuaikan nama modul
        $_SESSION['auth'] = [
            'user_id'       => (int)$u['id'],
            'public_id'     => $u['public_id'],
            'username'      => $u['username'],
            'roles'         => $this->model->getUserRoles((int)$u['id']),
            'nama'          => $u['nama'],
            'email'         => $u['email'],
            'user_type'     => $u['user_type'],
            'login_at'      => $now,
            'last_activity' => time(),
            'sid_created'   => time(),
            'ua'            => hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? ''),
            'force_cp'      => ((int)$u['must_change_password'] === 1),
        ];
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));

        $this->logAuth('SUCCESS', $login);
        auth_redirect();
    }

    /* =================================================================
     | 3. GUARD: dipanggil setiap request setelah login
     ================================================================= */
    public function guard()
    {
        $a = $_SESSION['auth'];

        // -- idle timeout
        if (time() - (int)($a['last_activity'] ?? 0) > AUTH_IDLE_LIMIT) {
            $this->forceLogout('Sesi berakhir karena tidak ada aktivitas.');
        }

        // -- session dipakai di browser lain (indikasi hijack)
        if (!hash_equals((string)($a['ua'] ?? ''), hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? ''))) {
            $this->forceLogout('Sesi tidak valid. Silakan login ulang.');
        }

        // -- cek ulang ke DB: dinonaktifkan / dihapus / password diganti
        $st = $this->model->getAuthState((int)$a['user_id'], (string)$a['login_at']);
        if (!$st || $st['status'] !== 'active') {
            $this->forceLogout('Akun tidak aktif. Hubungi administrator.');
        }
        if ((int)$st['pwd_changed'] === 1) {
            $this->forceLogout('Password telah diganti. Silakan login ulang.');
        }

        $_SESSION['auth']['force_cp']      = ((int)$st['must_change_password'] === 1);
        $_SESSION['auth']['last_activity'] = time();

        // -- rotasi session ID (tidak saat AJAX, hindari race condition request paralel)
        if (!auth_is_ajax() && time() - (int)($a['sid_created'] ?? 0) > AUTH_SID_ROTATE) {
            session_regenerate_id(true);
            $_SESSION['auth']['sid_created'] = time();
        }
    }

    /* =================================================================
     | 4. LOGOUT (POST + CSRF)
     ================================================================= */
    public function logout()
    {
        if (!auth_csrf_valid()) {
            auth_redirect();
        }
        $this->logAuth('LOGOUT', (string)auth_user('username'));
        $this->clearSession();
        auth_flash('msg', 'Anda berhasil logout.');
        auth_redirect();
    }

    /* =================================================================
     | 5. GANTI PASSWORD
     ================================================================= */
    public function openChangePassword()
    {
        if (auth_csrf_valid()) {
            $_SESSION['auth']['view_cp'] = true;
        }
        auth_redirect();
    }

    public function cancelChangePassword()
    {
        // tidak bisa batal jika diwajibkan admin
        if (auth_csrf_valid() && empty($_SESSION['auth']['force_cp'])) {
            unset($_SESSION['auth']['view_cp']);
        }
        auth_redirect();
    }

    public function changePasswordForm()
    {
        $err       = auth_flash('err');
        $isForced  = !empty($_SESSION['auth']['force_cp']);
        $nama      = (string)auth_user('nama');
        $pageTitle = 'Ganti Password';
        $cspNonce  = $this->sendCsp();
        require __DIR__ . '/view_change_password.php';
    }

    public function saveChangePassword()
    {
        if (!auth_csrf_valid()) {
            auth_flash('err', 'Sesi form kedaluwarsa. Silakan coba lagi.');
            auth_redirect();
        }

        $old  = (string)($_POST['old_password'] ?? '');
        $new  = (string)($_POST['new_password'] ?? '');
        $conf = (string)($_POST['confirm_password'] ?? '');
        $id   = (int)auth_user('user_id');
        $hash = $this->model->getPasswordHash($id);

        $err = null;
        if (!$hash || !password_verify($old, $hash)) {
            $err = 'Password lama salah.';
        } elseif (strlen($new) < 8 || strlen($new) > 72) {
            $err = 'Password baru harus 8–72 karakter.';
        } elseif (!preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
            $err = 'Password baru harus kombinasi huruf dan angka.';
        } elseif (strcasecmp($new, (string)auth_user('username')) === 0) {
            $err = 'Password tidak boleh sama dengan username.';
        } elseif (password_verify($new, $hash)) {
            $err = 'Password baru tidak boleh sama dengan password lama.';
        } elseif (!hash_equals($new, $conf)) {
            $err = 'Konfirmasi password tidak sama.';
        }

        if ($err) {
            $this->logAuth('CP_FAIL', (string)auth_user('username'));
            auth_flash('err', $err);
            auth_redirect();
        }

        if (!$this->model->updatePassword($id, password_hash($new, PASSWORD_DEFAULT))) {
            auth_flash('err', 'Gagal menyimpan password. Silakan coba lagi.');
            auth_redirect();
        }

        // -- login ulang dengan password baru (semua sesi lain otomatis ikut logout)
        $this->logAuth('CP_SUCCESS', (string)auth_user('username'));
        $this->clearSession();
        auth_flash('msg', 'Password berhasil diganti. Silakan login dengan password baru.');
        auth_redirect();
    }

    /* =================================================================
     | HELPER
     ================================================================= */
    private function clearSession()
    {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    private function forceLogout(string $msg)
    {
        $this->clearSession();
        auth_flash('err', $msg);
        if (auth_is_ajax()) {
            http_response_code(401);
            exit;
        }
        auth_redirect();
    }

    // CSP khusus halaman login: hanya script ber-nonce & sumber yang diizinkan
    private function sendCsp(): string
    {
        $nonce = base64_encode(random_bytes(16));
        header("Content-Security-Policy: default-src 'self'; "
            . "script-src 'self' 'nonce-{$nonce}' https://code.jquery.com; "
            . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
            . "font-src 'self' https://cdn.jsdelivr.net; "
            . "img-src 'self' data:; "
            . "form-action 'self'; frame-ancestors 'self'; base-uri 'self'; object-src 'none'");
        return $nonce;
    }

    // Log ke error_log server (input dibersihkan, anti log injection)
    private function logAuth(string $event, string $login)
    {
        $login = preg_replace('/[^A-Za-z0-9@._\-]/', '?', mb_substr($login, 0, 100));
        error_log(sprintf('[AUTH] %s user=%s ip=%s', $event, $login, $_SERVER['REMOTE_ADDR'] ?? '-'));
    }
}