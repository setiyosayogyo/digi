<?php
/**
 * MODULE : Register Modul (nama_modul = 'modul')
 * FILE   : index.php  (ROUTER)
 *
 * PROCESS FLOW:
 *  A. AKSI AJAX (APP_IS_ACTION) → do = save | toggle_status | delete → JSON → exit
 *  B. TAMPILAN → selected_menu: i = list | a = tambah | e = edit (id = tm_modul.id)
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;

require_once __DIR__ . '/controller.php';
$controller = new RegisterModulController($mysqli);

/* ---------- A. AKSI AJAX ---------- */
if (defined('APP_IS_ACTION')) {
    $controller->handle((string)($_POST['do'] ?? ''));
    return;
}

/* ---------- B. TAMPILAN ---------- */
$selectedMenu = (string)($_SESSION['menu']['selected_menu'] ?? 'i');
$id           = (string)($_SESSION['menu']['data']['id'] ?? '');

switch ($selectedMenu) {
    case 'a':
        $controller->add();
        break;
    case 'e':
        $id !== '' ? $controller->edit($id) : $controller->index();
        break;
    default:
        $controller->index();
        break;
}