<?php
/**
 * MODULE : Login / Auth
 * FILE   : view_change_password.php  (FORM GANTI PASSWORD)
 *
 * PROCESS FLOW:
 *  - Data ($err, $isForced, $nama, $cspNonce) dari controller->changePasswordForm()
 *  - Bar digabung di view: judul + tombol Batal (jika tidak wajib) + Logout
 *  - Submit → auth_action=cp_save → sukses → logout → login ulang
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
    body    { min-height: 100vh; background: #f1f4f9; }
    .cp-card{ max-width: 460px; width: 100%; border: 0; border-radius: 1rem; overflow: hidden; }
</style>
</head>
<body class="d-flex align-items-center justify-content-center p-3">

<div class="card cp-card shadow">

    <!-- ===== BAR (digabung di view) ===== -->
    <div class="bg-primary text-white px-3 py-2 d-flex align-items-center justify-content-between">
        <div class="fw-semibold">
            <i class="bi bi-key me-2"></i><?= auth_e($pageTitle) ?>
        </div>
        <div class="d-flex gap-1">
            <?php if (!$isForced) : ?>
                <form method="post" action="<?= auth_e(AUTH_BASE) ?>" class="d-inline">
                    <input type="hidden" name="auth_action" value="cp_cancel">
                    <?= auth_csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-light">
                        <i class="bi bi-arrow-left"></i> Batal
                    </button>
                </form>
            <?php endif; ?>
            <form method="post" action="<?= auth_e(AUTH_BASE) ?>" class="d-inline">
                <input type="hidden" name="auth_action" value="logout">
                <?= auth_csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-outline-light">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </button>
            </form>
        </div>
    </div>

    <div class="card-body p-4">
        <p class="mb-1">Halo, <strong><?= auth_e($nama) ?></strong></p>
        <?php if ($isForced) : ?>
            <div class="alert alert-warning py-2 small">
                <i class="bi bi-info-circle me-1"></i>Anda wajib mengganti password sebelum melanjutkan.
            </div>
        <?php endif; ?>
        <p class="text-muted small">Minimal 8 karakter, kombinasi huruf dan angka, tidak sama dengan username.</p>

        <?php if (!empty($err)) : ?>
            <div class="alert alert-danger py-2 small">
                <i class="bi bi-exclamation-triangle me-1"></i><?= auth_e($err) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= auth_e(AUTH_BASE) ?>" id="frmChangePass" novalidate>
            <input type="hidden" name="auth_action" value="cp_save">
            <?= auth_csrf_field() ?>

            <?php
            $cpFields = [
                ['id' => 'cpOld',  'name' => 'old_password',     'label' => 'Password lama',        'ac' => 'current-password'],
                ['id' => 'cpNew',  'name' => 'new_password',     'label' => 'Password baru',        'ac' => 'new-password'],
                ['id' => 'cpConf', 'name' => 'confirm_password', 'label' => 'Ulangi password baru', 'ac' => 'new-password'],
            ];
            foreach ($cpFields as $f) : ?>
                <div class="input-group mb-3">
                    <div class="form-floating">
                        <input type="password" class="form-control" id="<?= auth_e($f['id']) ?>"
                               name="<?= auth_e($f['name']) ?>" placeholder="<?= auth_e($f['label']) ?>"
                               maxlength="72" autocomplete="<?= auth_e($f['ac']) ?>" required>
                        <label for="<?= auth_e($f['id']) ?>"><?= auth_e($f['label']) ?></label>
                    </div>
                    <button type="button" class="btn btn-outline-secondary js-toggle-pass"
                            data-target="#<?= auth_e($f['id']) ?>" tabindex="-1" aria-label="Tampilkan password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            <?php endforeach; ?>

            <div class="small text-danger d-none mb-2" id="cpMsg"></div>

            <button type="submit" class="btn btn-primary w-100" id="btnCpSave">
                <i class="bi bi-save me-1"></i>Simpan Password
            </button>
        </form>
    </div>
</div>

<script src="<?= auth_e(AUTH_ASSET_JQUERY) ?>" nonce="<?= auth_e($cspNonce) ?>"></script>
<script nonce="<?= auth_e($cspNonce) ?>">
/* ------------------------------------------------------------------
 | Validasi ringan sisi client (validasi utama tetap di server)
 ------------------------------------------------------------------ */
$(document).on('click', '.js-toggle-pass', function () {
    const $p = $($(this).data('target'));
    $p.attr('type', $p.attr('type') === 'password' ? 'text' : 'password');
    $(this).find('i').toggleClass('bi-eye bi-eye-slash');
});

$(document).on('submit', '#frmChangePass', function (e) {
    const oldP = $('#cpOld').val(), newP = $('#cpNew').val(), conf = $('#cpConf').val();
    let msg = '';
    if (!oldP || !newP || !conf)                         msg = 'Semua kolom wajib diisi.';
    else if (newP.length < 8)                            msg = 'Password baru minimal 8 karakter.';
    else if (!/[A-Za-z]/.test(newP) || !/\d/.test(newP)) msg = 'Password baru harus kombinasi huruf dan angka.';
    else if (newP !== conf)                              msg = 'Konfirmasi password tidak sama.';

    if (msg) {
        e.preventDefault();
        $('#cpMsg').text(msg).removeClass('d-none');
        return;
    }
    $('#btnCpSave').prop('disabled', true)
        .html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...');
});
</script>
</body>
</html>