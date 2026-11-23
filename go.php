<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/system/conn.php';

function is_logged_in(): bool {
    return !empty($_SESSION['userName']);
}

function safe_local_redirect(string $path): void {
    if ($path === '' || $path[0] !== '/' || preg_match('#^\w+://#', $path)) {
        $path = '/byw/';
    }
    session_write_close();              // pastikan session tersimpan sebelum redirect
    header("Location: {$path}");
    exit;
}

function fetch_modul_by_id(int $id): ?array {
    global $mysqli;
    try {
        $stmt = $mysqli->prepare("
            SELECT `group`, nama_modul, title, directory, sidebar, navbar
            FROM tm_modul
            WHERE id = ?
            LIMIT 1
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    } catch (Throwable $e) {
        error_log("go.php db error: " . $e->getMessage());
        return null;
    }
}

function set_menu_session(int $id, string $selected_menu, array $data = []): bool {
    $mod = fetch_modul_by_id($id);
    if (!$mod) {
        return false;
    }
    $_SESSION['menu'] = [
        'modul'         => $mod['nama_modul'],
        'selected_menu' => $selected_menu,
        'data'          => $data,
        'directory'     => $mod['directory'],
        'title'         => $mod['title'],
        'navbar'        => $mod['navbar'],
        'sidebar'       => $mod['sidebar'],
        'group'         => $mod['group'],
    ];
    return true;
}

// === Ambil parameter ===
$id       = (int)($_GET['i'] ?? 0);
$selected = trim($_GET['sm'] ?? '');

$data = $_GET;
unset($data['i'], $data['sm'], $data['debug']);

if ($id <= 0 || $selected === '') {
    die('Parameter i atau sm kosong / tidak valid.');
}

// Belum login → simpan target, lempar ke login
// if (!is_logged_in()) {
//     $_SESSION['menu'] = [
//         'id'            => $id,
//         'selected_menu' => $selected,
//         'data'          => $data,
//     ];
//     safe_local_redirect('/byw/pages/_login2/login.php');
// }

// Sudah login → set menu
if (!set_menu_session($id, $selected, $data)) {
    die("Modul dengan id {$id} tidak ditemukan di tm_modul.");
}
unset($_SESSION['post_login_target']);

safe_local_redirect('/byw/pages/_login2/login.php');

// Mode debug: http://10.204.46.29/byw/go.php?i=51&sm=i&debug=1
if (isset($_GET['debug'])) {
    echo '<pre>Session ID: ' . session_id() . "\n";
    print_r($_SESSION);
    echo '</pre>';
    // die();
    exit;
}

safe_local_redirect('/byw/');