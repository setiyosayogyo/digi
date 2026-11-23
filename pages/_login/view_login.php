<?php
/**
 * MODULE : Login / Auth
 * FILE   : view_login.php  (FORM LOGIN)
 *
 * ✅ ATURAN:
 *  - View TIDAK hit DB, data ($err, $msg, $old, $cspNonce) dari controller->index()
 *  - Bar (header) digabung langsung di view, tanpa addbar.php
 *  - Form POST ke /digi/ (auth_action=login) → PRG → address bar tetap bersih
 *  - Semua output lewat auth_e() (anti XSS), script wajib pakai nonce (CSP)
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= auth_e($pageTitle) ?> | <?= auth_e(AUTH_APP_NAME) ?></title>
<link rel="stylesheet" href="<?= auth_e(AUTH_ASSET_BS_CSS) ?>">
<link rel="stylesheet" href="<?= auth_e(AUTH_ASSET_BS_ICON) ?>">
<style>
    body        { min-height: 100vh; background: linear-gradient(135deg, #0b5ed7 0%, #0aa2c0 100%); }
    .login-card { max-width: 410px; width: 100%; border: 0; border-radius: 1rem; overflow: hidden; }
    .login-bar  { background: #0b5ed7; }
</style>
</head>
<body class="d-flex align-items-center justify-content-center p-3">

<div class="card login-card shadow-lg">

    <!-- ===== BAR (digabung di view) ===== -->
    <div class="login-bar text-white px-4 py-3 d-flex align-items-center justify-content-between">
        <div class="fw-semibold">
            <i class="bi bi-shield-lock me-2"></i><?= auth_e(AUTH_APP_NAME) ?>
        </div>
        <small class="opacity-75"><i class="bi bi-lock-fill me-1"></i>Secure Login</small>
    </div>

    <div class="card-body p-4 p-md-5">
        <div class="text-center mb-4">
            <h5 class="fw-bold mb-1">Selamat datang</h5>
            <small class="text-muted">Silakan login untuk melanjutkan</small>
        </div>

        <?php if (!empty($err)) : ?>
            <div class="alert alert-danger py-2 small">
                <i class="bi bi-exclamation-triangle me-1"></i><?= auth_e($err) ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($msg)) : ?>
            <div class="alert alert-success py-2 small">
                <i class="bi bi-check-circle me-1"></i><?= auth_e($msg) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= auth_e(AUTH_BASE) ?>" id="frmLogin" novalidate>
            <input type="hidden" name="auth_action" value="login">
            <?= auth_csrf_field() ?>

            <div class="form-floating mb-3">
                <input type="text" class="form-control" id="loginUsername" name="username"
                       placeholder="Username" maxlength="255" autocomplete="username"
                       value="<?= auth_e($old ?? '') ?>" required autofocus>
                <label for="loginUsername">Username / NIK / Email</label>
                <div class="invalid-feedback">Wajib diisi.</div>
            </div>

            <div class="input-group mb-4">
                <div class="form-floating">
                    <input type="password" class="form-control" id="loginPassword" name="password"
                           placeholder="Password" maxlength="255" autocomplete="current-password" required>
                    <label for="loginPassword">Password</label>
                </div>
                <button type="button" class="btn btn-outline-secondary js-toggle-pass"
                        data-target="#loginPassword" tabindex="-1" aria-label="Tampilkan password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2" id="btnLogin">
                <i class="bi bi-box-arrow-in-right me-1"></i>Login
            </button>
        </form>
    </div>

    <div class="card-footer bg-light text-center small text-muted py-2">
        Lupa password? Hubungi administrator aplikasi.
    </div>
</div>

<script src="<?= auth_e(AUTH_ASSET_JQUERY) ?>" nonce="<?= auth_e($cspNonce) ?>"></script>
<script nonce="<?= auth_e($cspNonce) ?>">
/* ------------------------------------------------------------------
 | 1. Tampilkan / sembunyikan password
 | 2. Validasi ringan sisi client + cegah double submit
 |    (validasi utama tetap di server)
 ------------------------------------------------------------------ */
$(document).on('click', '.js-toggle-pass', function () {
    const $p = $($(this).data('target'));
    $p.attr('type', $p.attr('type') === 'password' ? 'text' : 'password');
    $(this).find('i').toggleClass('bi-eye bi-eye-slash');
});

$(document).on('submit', '#frmLogin', function (e) {
    const $u = $('#loginUsername'), $p = $('#loginPassword');
    $u.toggleClass('is-invalid', !$.trim($u.val()));
    $p.toggleClass('is-invalid', !$p.val());
    if ($('#frmLogin .is-invalid').length) { e.preventDefault(); return; }
    $('#btnLogin').prop('disabled', true)
        .html('<span class="spinner-border spinner-border-sm me-2"></span>Memproses...');
});
</script>
</body>
</html>