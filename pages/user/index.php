<?php
/**
 * MODULE : User
 * FILE   : index.php  (ROUTER)
 *
 * PROCESS FLOW:
 *  A. AKSI AJAX (APP_IS_ACTION, diset app_handle_action setelah cek AJAX + CSRF + RBAC)
 *     do = save | reset_password | toggle_status | delete → JSON → exit
 *  B. TAMPILAN (dari app_render_content)
 *     selected_menu: i = list | a = tambah | e = edit (id = public_id)
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;

require_once __DIR__ . '/controller.php';
$controller = new UserController($mysqli);

/* ---------- A. AKSI AJAX ---------- */
if (defined('APP_IS_ACTION')) {
    $controller->handle((string)($_POST['do'] ?? ''));   // selalu exit (JSON)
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