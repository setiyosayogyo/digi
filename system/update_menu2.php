<?php
session_start();

// TAMBAH: wajib login
if (empty($_SESSION['userName'])) { http_response_code(401); exit('Unauthorized'); }

unset($_SESSION['menu']);

if (isset($_POST['modul'])) {
    $modulName = $_POST['modul'];
    $menu = isset($_POST['menu']) ? $_POST['menu'] : null;
    $data = isset($_POST['data']) ? $_POST['data'] : null;

    // Simpan data dasar ke session
    $_SESSION['menu']['modul'] = $modulName;
    $_SESSION['menu']['selected_menu'] = $menu;

    // Loop semua data POST dan masukkan ke session['menu']
    foreach ($_POST as $key => $value) {
        if ($key !== 'modul' && $key !== 'menu') {
            // TAMBAH: hanya nilai teks pendek, tolak array/teks besar
            if (is_string($value) && strlen($value) <= 200) {
                $_SESSION['menu']['data'][$key] = $value;
            }
        }
    }

    // Ambil data dari sidebar_access
    if (isset($_SESSION['sidebar_access'])) {
        foreach ($_SESSION['sidebar_access'] as $item) {
            if ($item['nama_modul'] === $modulName) {
                $_SESSION['menu']['directory'] = $item['directory'];
                $_SESSION['menu']['title'] = $item['title'];
                $_SESSION['menu']['navbar'] = $item['navbar'];
                $_SESSION['menu']['sidebar'] = $item['sidebar'];
                $_SESSION['menu']['group'] = $item['group'];
                exit;
            }
        }
    }

    // echo "Modul not found";
} else {
    echo "Invalid request";
}
?>
