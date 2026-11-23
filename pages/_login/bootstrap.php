<?php
/**
 * MODULE : Login / Auth
 * FILE   : bootstrap.php
 * PURPOSE: Session hardening + security header + helper keamanan
 *
 * ✅ ATURAN KERAS:
 * - Di-require PALING ATAS digi/index.php, sebelum ada output apa pun
 * - Hapus session_start()/ini_set session lama di digi/index.php (diganti file ini)
 * - Semua helper diberi prefix auth_ supaya tidak bentrok dengan function existing
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;

/* ------------------------------------------------------------------
 | KONFIGURASI
 ------------------------------------------------------------------ */
const AUTH_BASE         = '/digi/';      // folder aplikasi (akhiri dengan /)
const AUTH_APP_NAME     = 'DIGI';
const AUTH_SESS_NAME    = 'DIGISESSID';  // unik per aplikasi (byw/bwg/digi jangan sama)
const AUTH_IDLE_LIMIT   = 3000;          // 50 menit tanpa aktivitas → logout
const AUTH_SID_ROTATE   = 900;           // ganti session ID tiap 15 menit
const AUTH_MAX_FAIL     = 5;             // gagal 5x → akun dikunci
const AUTH_LOCK_MINUTES = 15;            // lama kunci (menit)
// Hash dummy untuk menyamakan waktu respon saat user tidak ditemukan (anti user enumeration)
const AUTH_DUMMY_HASH   = '$2y$10$.vGA1O9wmRjrwAVXD98HNOgsNpDczlqm3Jq7KnEd1rVAGv3Fykk1a';

// Ganti ke file lokal jika server tidak punya akses internet, contoh: '/digi/assets/css/bootstrap.min.css'
const AUTH_ASSET_BS_CSS  = 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css';
const AUTH_ASSET_BS_ICON = 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css';
const AUTH_ASSET_JQUERY  = 'https://code.jquery.com/jquery-3.7.1.min.js';

/* ------------------------------------------------------------------
 | SESSION HARDENING
 ------------------------------------------------------------------ */
if (session_status() === PHP_SESSION_NONE) {
    $authIsHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['SERVER_PORT'] ?? '') == 443);

    ini_set('session.use_strict_mode', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.use_trans_sid', 0);
    ini_set('session.gc_maxlifetime', AUTH_IDLE_LIMIT);
    ini_set('session.sid_length', 48);
    ini_set('session.sid_bits_per_character', 6);
    // ini_set('session.save_path', 'D:/php_sessions/digi');  // AKTIFKAN: folder di luar htdocs & tidak di-share

    session_name(AUTH_SESS_NAME);
    session_set_cookie_params([
        'lifetime' => 0,               // cookie hilang saat browser ditutup
        'path'     => AUTH_BASE,       // cookie tidak terkirim ke /byw/ atau /bwg/
        'domain'   => '',
        'secure'   => $authIsHttps,    // set true permanen setelah full HTTPS
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    unset($authIsHttps);
}

/* ------------------------------------------------------------------
 | SECURITY HEADER (berlaku untuk seluruh aplikasi)
 ------------------------------------------------------------------ */
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

if (empty($_SESSION['_csrf'])) {
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
}

/* ------------------------------------------------------------------
 | HELPER
 ------------------------------------------------------------------ */
function auth_e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function auth_csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . auth_e($_SESSION['_csrf'] ?? '') . '">';
}

function auth_csrf_valid(): bool
{
    $token = $_POST['_csrf'] ?? '';
    return is_string($token) && $token !== ''
        && hash_equals($_SESSION['_csrf'] ?? '', $token);
}

function auth_is_ajax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

// PRG: selalu kembali ke URL bersih /digi/
function auth_redirect(): void
{
    header('Location: ' . AUTH_BASE, true, 303);
    exit;
}

// Pesan sekali tampil (set: auth_flash('err','x') | ambil: auth_flash('err'))
function auth_flash(string $key, $val = null)
{
    if ($val !== null) {
        $_SESSION['_flash'][$key] = $val;
        return null;
    }
    $v = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $v;
}

// Data user login untuk dipakai modul lain, contoh: auth_user('nama')
function auth_user(string $key)
{
    return $_SESSION['auth'][$key] ?? null;
}