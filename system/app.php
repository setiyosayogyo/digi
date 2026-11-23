<?php
/**
 * FILE   : system/app.php  (MODULE RESOLVER)
 * TABLE  : tm_modul, tm_modul_role, tm_user_role, tm_role
 *
 * PROCESS FLOW:
 *  1. app_handle_nav()    → POST app_action=nav  (non-AJAX)          → PRG
 *  2. app_handle_load()   → POST app_action=load (AJAX)              → HTML isi modul → exit
 *  3. app_handle_action() → POST app_action=act  (AJAX)              → index.php modul (APP_IS_ACTION) → JSON → exit
 *  4. app_resolve()       → $title, $nav, $sidebar, $content untuk dist/view.php
 *
 * ✅ ATURAN KERAS:
 *  - Client hanya mengirim NAMA modul, server yang menentukan file (whitelist DB + RBAC)
 *  - Nama folder/file dari DB WAJIB lolos regex + realpath (anti LFI)
 *  - Detail error hanya ke log, user dapat kode referensi
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;

const APP_PLANT         = '90A8';
const APP_DEFAULT_MODUL = 'home';
const APP_MODULE_TTL    = 300;                       // cache daftar modul (detik)
const APP_DEBUG         = false;                     // true HANYA di laptop dev
const ACC_READ  = 1;                                 // level akses modul
const ACC_WRITE = 2;
const ACC_FULL  = 3;

define('APP_PAGES_DIR',  realpath(__DIR__ . '/../pages'));
define('APP_LAYOUT_DIR', realpath(__DIR__ . '/../menu'));

/* ------------------------------------------------------------------
 | 1. DAFTAR MODUL YANG BOLEH DIAKSES USER + LEVEL AKSES (cache session)
 |    Banyak role → ambil level TERTINGGI
 ------------------------------------------------------------------ */
function app_load_modules(mysqli $db, bool $fresh = false): array
{
    $c = $_SESSION['_modules'] ?? null;
    if (!$fresh && is_array($c) && !empty($c['list']) && is_array($c['list'])
        && (time() - (int)($c['t'] ?? 0)) < APP_MODULE_TTL) {
        return $c['list'];
    }

    $list = [];
    $uid  = (int)auth_user('user_id');
    $sql  = "SELECT m.nama_modul, m.`group`, m.title, m.icon, m.directory, m.sidebar, m.navbar, m.hidden, x.akses
             FROM tm_modul m
             JOIN (
                 SELECT mr.modul_id, MAX(mr.akses) AS akses
                 FROM tm_modul_role mr
                 JOIN tm_user_role ur ON ur.role_id = mr.role_id AND ur.user_id = ?
                 JOIN tm_role r       ON r.id = mr.role_id AND r.status = 'active'
                 GROUP BY mr.modul_id
             ) x ON x.modul_id = m.id
             WHERE m.plant_id = ? AND m.status = 'active'
             ORDER BY m.urutan, m.id";
    try {
        $stmt = $db->prepare($sql);
        if (!$stmt) throw new RuntimeException($db->error);
        $plant = APP_PLANT;
        $stmt->bind_param('is', $uid, $plant);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $row['akses'] = (int)$row['akses'];
            $list[$row['nama_modul']] = $row;
        }
        $stmt->close();
    } catch (Throwable $e) {
        error_log('[APP] load modul gagal: ' . $e->getMessage());
    }

    if (!$list) {
        error_log("[APP] user_id={$uid} tidak punya modul aktif di plant " . APP_PLANT);
        unset($_SESSION['_modules']);
        return [];
    }

    $_SESSION['_modules'] = ['t' => time(), 'list' => $list];
    return $list;
}

// Level akses user login untuk modul tertentu: 0 = tidak ada, 1 = read, 2 = write, 3 = full
function app_access(string $modul): int
{
    return (int)($_SESSION['_modules']['list'][$modul]['akses'] ?? 0);
}

/* ------------------------------------------------------------------
 | 2. VALIDASI PATH (anti LFI)
 ------------------------------------------------------------------ */
function app_safe_path(string $baseDir, string $name, bool $isFile): ?string
{
    $re = $isFile ? '/^[A-Za-z0-9_\-]+\.php$/' : '/^[A-Za-z0-9_\-]+$/';
    if (!$baseDir || !preg_match($re, $name)) return null;

    $full = realpath($baseDir . DIRECTORY_SEPARATOR . $name);
    if ($full === false || strpos($full, $baseDir . DIRECTORY_SEPARATOR) !== 0) return null;
    if ($isFile ? !is_file($full) : !is_file($full . DIRECTORY_SEPARATOR . 'index.php')) return null;
    return $full;
}

/* ------------------------------------------------------------------
 | 3. SIMPAN MODUL TUJUAN KE SESSION
 ------------------------------------------------------------------ */
function app_set_menu(array $mods, string $modul, $menu, $id): bool
{
    if (!isset($mods[$modul])) return false;
    $menu = (string)$menu;
    $_SESSION['menu'] = [
        'modul'         => $modul,
        'group'         => $mods[$modul]['group'],
        'title'         => $mods[$modul]['title'],
        'selected_menu' => in_array($menu, ['i', 'a', 'e', 'd', 'x'], true) ? $menu : 'i',
        'data'          => ['id' => mb_substr(trim((string)$id), 0, 64)],
    ];
    return true;
}

/* ------------------------------------------------------------------
 | 4a. NAVIGASI NON-AJAX (fallback) → PRG
 ------------------------------------------------------------------ */
function app_handle_nav(mysqli $db): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['app_action'] ?? '') !== 'nav') return;

    if (auth_csrf_valid()) {
        app_set_menu(app_load_modules($db), (string)($_POST['modul'] ?? ''),
                     $_POST['selected_menu'] ?? 'i', $_POST['id'] ?? '');
    }
    auth_redirect();
}

/* ------------------------------------------------------------------
 | 4b. NAVIGASI AJAX → kirim isi modul saja
 ------------------------------------------------------------------ */
function app_handle_load(mysqli $db): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['app_action'] ?? '') !== 'load') return;

    if (!auth_is_ajax()) auth_redirect();
    if (!auth_csrf_valid()) { http_response_code(403); exit; }

    $mods  = app_load_modules($db);
    $modul = (string)($_POST['modul'] ?? '');
    if (!app_set_menu($mods, $modul, $_POST['selected_menu'] ?? 'i', $_POST['id'] ?? '')) {
        error_log("[APP] akses modul ditolak: {$modul} user=" . (int)auth_user('user_id'));
        http_response_code(403);
        exit;
    }

    $app = app_resolve($db);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Page-Title: ' . rawurlencode($app['title']));
    header('X-Layout: ' . rawurlencode(app_layout_key($app)));

    app_render_content($db, $app['content']);
    exit;
}

/* ------------------------------------------------------------------
 | 4c. AKSI MODUL AJAX → index.php modul (cabang APP_IS_ACTION) → JSON
 |     POST app_action=act, modul=<nama_modul>, _csrf, do=<aksi>, ...
 ------------------------------------------------------------------ */
function app_handle_action(mysqli $db): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['app_action'] ?? '') !== 'act') return;

    header('Content-Type: application/json; charset=utf-8');
    $fail = function (int $code, string $msg): void {
        http_response_code($code);
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    };

    if (!auth_is_ajax())    $fail(400, 'Request tidak valid.');
    if (!auth_csrf_valid()) $fail(403, 'Sesi form kedaluwarsa. Muat ulang halaman.');

    $mods  = app_load_modules($db, true);            // aksi selalu cek RBAC terbaru dari DB
    $modul = (string)($_POST['modul'] ?? '');
    if (!isset($mods[$modul])) $fail(403, 'Akses ditolak.');

    $dir = app_safe_path(APP_PAGES_DIR, $mods[$modul]['directory'], false);
    if ($dir === null) $fail(404, 'Aksi tidak tersedia.');

    define('APP_IS_ACTION', true);                   // penanda dari SERVER, tidak bisa dipalsukan browser
    $mysqli = $db;                                   // dipakai index.php modul
    $level  = ob_get_level();
    ob_start();

    try {
        require $dir . DIRECTORY_SEPARATOR . 'index.php';
        // sampai sini = modul TIDAK punya cabang aksi (controller tidak exit)
        while (ob_get_level() > $level) ob_end_clean();   // buang HTML yang terlanjur dirender
    } catch (Throwable $e) {
        while (ob_get_level() > $level) ob_end_clean();
        $ref = strtoupper(bin2hex(random_bytes(4)));
        error_log(sprintf("[ACTION ERROR %s] modul=%s user=%d\n%s @ %s:%d\n%s",
            $ref, $modul, (int)auth_user('user_id'), $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString()));
        $fail(500, 'Terjadi kesalahan. Kode referensi: ' . $ref);
    }
    $fail(400, 'Aksi tidak dikenal.');
}

/* ------------------------------------------------------------------
 | 5. RESOLVE MODUL AKTIF
 ------------------------------------------------------------------ */
function app_resolve(mysqli $db): array
{
    $mods = app_load_modules($db);
    $want = (string)($_SESSION['menu']['modul'] ?? APP_DEFAULT_MODUL);
    if (!isset($mods[$want]) || !isset($mods[APP_DEFAULT_MODUL])) {
        $mods = app_load_modules($db, true);         // cache diragukan → ambil ulang dari DB
    }

    $name = $want;
    if (!isset($mods[$name])) {                       // tidak ada / tidak berizin → home
        $name = APP_DEFAULT_MODUL;
        app_set_menu($mods, $name, 'i', '');
    }

    if (!isset($mods[$name])) {
        http_response_code(403);
        if (auth_is_ajax()) exit;
        ?>
        <!doctype html><html lang="id"><head><meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Akses ditolak | <?= auth_e(AUTH_APP_NAME) ?></title>
        <link rel="stylesheet" href="<?= auth_e(AUTH_ASSET_BS_CSS) ?>"></head>
        <body class="bg-light d-flex align-items-center justify-content-center p-3" style="min-height:100vh">
        <div class="card shadow-sm border-0 text-center" style="max-width:420px;width:100%"><div class="card-body p-4">
            <h5 class="text-danger mb-2">Akses ditolak</h5>
            <p class="mb-3">Halo <?= auth_e(auth_user('nama')) ?>, akun Anda belum memiliki akses modul.
               Hubungi administrator.</p>
            <form method="post" action="<?= auth_e(AUTH_BASE) ?>">
                <input type="hidden" name="auth_action" value="logout">
                <?= auth_csrf_field() ?>
                <button type="submit" class="btn btn-outline-danger">Logout</button>
            </form>
        </div></div></body></html>
        <?php
        exit;
    }

    $m       = $mods[$name];
    $content = app_safe_path(APP_PAGES_DIR, $m['directory'], false);
    if ($content === null) {
        error_log("[APP] directory modul tidak valid: {$name}");
    }

    return [
        'title'   => $m['title'],
        'nav'     => $m['navbar']  ? app_safe_path(APP_LAYOUT_DIR, $m['navbar'],  true) : null,
        'sidebar' => $m['sidebar'] ? app_safe_path(APP_LAYOUT_DIR, $m['sidebar'], true) : null,
        'content' => $content,
        'modules' => $mods,
    ];
}

// Penanda layout: kalau berbeda dengan halaman saat ini → JS reload penuh
function app_layout_key(array $app): string
{
    return basename((string)$app['nav']) . '|' . basename((string)$app['sidebar']);
}

/* ------------------------------------------------------------------
 | 6. RENDER ISI MODUL (dipakai view.php & AJAX load)
 |    - Output modul ditampung (ob) → error di tengah tidak merusak layout
 |    - Warning/notice diubah jadi exception → ikut tertangkap
 ------------------------------------------------------------------ */
function app_render_content(mysqli $mysqli, ?string $contentDir): void
{
    if ($contentDir === null) {
        app_error_card('Modul belum tersedia.', null);
        return;
    }

    $level = ob_get_level();
    ob_start();
    set_error_handler(function ($no, $msg, $file, $line) {
        if (!(error_reporting() & $no)) return false;
        throw new ErrorException($msg, 0, $no, $file, $line);
    });

    try {
        include $contentDir . DIRECTORY_SEPARATOR . 'index.php';
        $html = ob_get_clean();
        restore_error_handler();
        echo $html;
    } catch (Throwable $e) {
        while (ob_get_level() > $level) ob_end_clean();
        restore_error_handler();

        $ref = strtoupper(bin2hex(random_bytes(4)));
        error_log(sprintf(
            "[MODULE ERROR %s] modul=%s user=%d\nMessage : %s\nFile    : %s:%d\nTrace   :\n%s",
            $ref, $_SESSION['menu']['modul'] ?? '-', (int)auth_user('user_id'),
            $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString()
        ));
        if (auth_is_ajax()) http_response_code(500);
        app_error_card('Modul gagal dimuat. Silakan hubungi administrator.', $ref, $e);
    }
}

function app_error_card(string $msg, ?string $ref, ?Throwable $e = null): void
{
    ?>
    <div class="card border-danger shadow-sm my-3">
        <div class="card-body">
            <h5 class="text-danger mb-2"><i class="bi bi-exclamation-octagon me-2"></i>Terjadi kesalahan</h5>
            <p class="mb-1"><?= auth_e($msg) ?></p>
            <?php if ($ref) : ?>
                <small class="text-muted">Kode referensi: <strong><?= auth_e($ref) ?></strong></small>
            <?php endif; ?>
            <?php if (APP_DEBUG && $e) : ?>
                <pre class="small bg-dark text-light p-2 mt-3 mb-0 rounded" style="white-space:pre-wrap"><?=
                    auth_e(get_class($e) . ': ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine())
                ?></pre>
            <?php endif; ?>
        </div>
    </div>
    <?php
}