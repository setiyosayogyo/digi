<?php
/**
 * FILE   : system/profile.php  (FOTO PROFIL)
 *
 * PROCESS FLOW:
 *  1. foto_url_user()          → URL foto user login (fallback: file lama by nama → blank)
 *  2. app_handle_foto_upload() → POST app_action=foto_upload (AJAX + CSRF) → JSON → exit
 *
 * ✅ ATURAN KERAS:
 *  - Nama file = public_id (UUID), BUKAN input user / nama
 *  - Gambar SELALU di-encode ulang via GD (buang EXIF & payload tersembunyi)
 *  - Tulis ke file .tmp dulu lalu rename (file tidak pernah setengah jadi)
 *  - Detail error hanya ke log
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;

const FOTO_DIR_REL    = 'public/foto_user';
const FOTO_MAX_BYTES  = 2 * 1024 * 1024;   // 2 MB
const FOTO_MAX_PIXELS = 25000000;          // 25 MP (cegah decompression bomb)
const FOTO_OUT_SIZE   = 400;               // hasil 400x400 px
const FOTO_UUID_RE    = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

function foto_dir(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'foto_user';
}

/* ------------------------------------------------------------------
 | 1. URL FOTO USER LOGIN
 ------------------------------------------------------------------ */
function foto_url_user(): string
{
    $base = AUTH_BASE . FOTO_DIR_REL . '/';
    $pid  = (string)auth_user('public_id');

    if (preg_match(FOTO_UUID_RE, $pid)) {
        $f = foto_dir() . DIRECTORY_SEPARATOR . $pid . '.jpg';
        if (is_file($f)) return $base . $pid . '.jpg?v=' . filemtime($f);
    }

    // fallback foto lama (nama UPPERCASE) supaya foto existing tetap tampil
    $old = preg_replace('/[^A-Z0-9 ._-]/', '', strtoupper(trim((string)auth_user('nama'))));
    if ($old !== '') {
        $f = foto_dir() . DIRECTORY_SEPARATOR . $old . '.jpg';
        if (is_file($f)) return $base . rawurlencode($old) . '.jpg?v=' . filemtime($f);
    }
    return AUTH_BASE . 'dist/assets/img/blank_user.png';
}

/* ------------------------------------------------------------------
 | 2. UPLOAD FOTO (AJAX)
 ------------------------------------------------------------------ */
function app_handle_foto_upload(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['app_action'] ?? '') !== 'foto_upload') return;

    header('Content-Type: application/json; charset=utf-8');
    $out = function (int $code, bool $ok, string $msg, array $extra = []): void {
        http_response_code($code);
        echo json_encode(['success' => $ok, 'message' => $msg] + $extra);
        exit;
    };

    if (!auth_is_ajax())     $out(400, false, 'Request tidak valid.');
    if (!auth_csrf_valid())  $out(403, false, 'Sesi form kedaluwarsa. Muat ulang halaman.');

    $pid = (string)auth_user('public_id');
    if (!preg_match(FOTO_UUID_RE, $pid)) $out(400, false, 'User tidak valid.');

    // -- validasi file upload
    $f = $_FILES['foto'] ?? null;
    if (!is_array($f) || !isset($f['error']) || is_array($f['error'])) $out(400, false, 'File tidak ditemukan.');
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) $out(400, false, 'Ukuran file maksimal 2 MB.');
    if ($f['error'] !== UPLOAD_ERR_OK)          $out(400, false, 'Upload gagal (kode ' . (int)$f['error'] . ').');
    if (!is_uploaded_file($f['tmp_name']))      $out(400, false, 'Upload tidak valid.');
    if ($f['size'] <= 0 || $f['size'] > FOTO_MAX_BYTES) $out(400, false, 'Ukuran file maksimal 2 MB.');

    // -- validasi isi gambar (bukan dari ekstensi / MIME kiriman browser)
    $info = @getimagesize($f['tmp_name']);
    if ($info === false) $out(400, false, 'File bukan gambar.');
    [$w, $h] = $info;
    $mime    = $info['mime'];
    $loaders = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'];
    if (!isset($loaders[$mime]))                     $out(400, false, 'Format harus JPG, PNG, atau WEBP.');
    if ($w < 32 || $h < 32 || $w * $h > FOTO_MAX_PIXELS) $out(400, false, 'Dimensi gambar tidak didukung.');

    if (!function_exists('imagecreatetruecolor') || !function_exists($loaders[$mime])) {
        error_log('[FOTO] ekstensi GD belum aktif / tidak mendukung ' . $mime);
        $out(500, false, 'Fitur upload foto belum aktif di server.');
    }

    $loader = $loaders[$mime];
    $src    = @$loader($f['tmp_name']);      // ✅ benar

    if (!$src) $out(400, false, 'Gagal membaca gambar.');

    // -- koreksi rotasi foto dari HP (EXIF orientation)
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($f['tmp_name']);
        $rot  = [3 => 180, 6 => -90, 8 => 90][(int)($exif['Orientation'] ?? 1)] ?? 0;
        if ($rot) {
            $r = imagerotate($src, $rot, 0);
            if ($r) { imagedestroy($src); $src = $r; $w = imagesx($src); $h = imagesy($src); }
        }
    }

    // -- crop tengah persegi + resize → encode ulang (EXIF & payload terbuang)
    $side = min($w, $h);
    $size = min(FOTO_OUT_SIZE, $side);
    $dst  = imagecreatetruecolor($size, $size);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));   // background putih untuk PNG transparan
    imagecopyresampled($dst, $src, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), $size, $size, $side, $side);
    imagedestroy($src);

    // -- simpan atomik
    $dir = foto_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
        imagedestroy($dst);
        error_log('[FOTO] folder tidak bisa dibuat: ' . $dir);
        $out(500, false, 'Gagal menyimpan foto.');
    }
    $target = $dir . DIRECTORY_SEPARATOR . $pid . '.jpg';
    $tmpOut = $target . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $ok     = imagejpeg($dst, $tmpOut, 85);
    imagedestroy($dst);

    if (!$ok || !@rename($tmpOut, $target)) {
        @unlink($tmpOut);
        error_log('[FOTO] gagal tulis: ' . $target);
        $out(500, false, 'Gagal menyimpan foto.');
    }

    error_log(sprintf('[FOTO] UPDATE user_id=%d ip=%s', (int)auth_user('user_id'), $_SERVER['REMOTE_ADDR'] ?? '-'));
    $out(200, true, 'Foto berhasil diupdate.', [
        'url' => AUTH_BASE . FOTO_DIR_REL . '/' . $pid . '.jpg?v=' . filemtime($target),
    ]);
}