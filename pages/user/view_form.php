<?php
/**
 * MODULE : User
 * FILE   : view_form.php  (TAMBAH / EDIT + ASSIGN ROLE)
 * Data: $mode, $user, $userRoleIds, $roles, $userTypes, $isSelf dari controller
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;
$isEdit = ($mode === 'edit');
?>
<div class="container-fluid py-3" id="userModule">

    <!-- ===== ADDBAR ===== -->
    <div id="menu_addbar">
        <button type="button" class="btn btn-sm btn-secondary js-nav" data-modul="user" data-menu="i">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </button>
        <button type="submit" form="frmUser" class="btn btn-sm btn-primary" id="btnUserSave">
            <i class="bi bi-save me-1"></i>Simpan
        </button>
    </div>

    <h5 class="mb-3"><?= $isEdit ? 'Edit User' : 'Tambah User' ?></h5>

    <?php if ($isSelf) : ?>
        <div class="alert alert-info py-2 small">
            <i class="bi bi-info-circle me-1"></i>Ini akun Anda sendiri. Role ADMINISTRATOR tidak bisa dicabut dari akun sendiri.
        </div>
    <?php endif; ?>

    <form id="frmUser" novalidate autocomplete="off">
        <input type="hidden" name="do"   value="save">
        <input type="hidden" name="mode" value="<?= auth_e($mode) ?>">
        <input type="hidden" name="id"   value="<?= auth_e($user['public_id']) ?>">

        <div class="row g-3">
            <!-- ===== DATA USER ===== -->
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header fw-semibold"><i class="bi bi-person me-1"></i>Data User</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="fUsername" class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="fUsername" name="username" maxlength="50"
                                   value="<?= auth_e($user['username']) ?>" <?= $isEdit ? 'readonly' : 'required' ?>>
                            <div class="form-text"><?= $isEdit ? 'Username tidak bisa diubah.' : '3–50 karakter: huruf, angka, titik, minus, underscore.' ?></div>
                        </div>
                        <div class="mb-3">
                            <label for="fNama" class="form-label">Nama <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="fNama" name="nama" maxlength="150"
                                   value="<?= auth_e($user['nama']) ?>" required>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6 mb-3">
                                <label for="fNik" class="form-label">NIK</label>
                                <input type="text" class="form-control" id="fNik" name="nik" maxlength="30"
                                       value="<?= auth_e($user['nik'] ?? '') ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="fType" class="form-label">Tipe User</label>
                                <select class="form-select" id="fType" name="user_type">
                                    <?php foreach ($userTypes as $val => $label) : ?>
                                        <option value="<?= auth_e($val) ?>" <?= $user['user_type'] === $val ? 'selected' : '' ?>><?= auth_e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6 mb-3">
                                <label for="fEmail" class="form-label">Email</label>
                                <input type="email" class="form-control" id="fEmail" name="email" maxlength="255"
                                       value="<?= auth_e($user['email'] ?? '') ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="fMobile" class="form-label">No. HP</label>
                                <input type="text" class="form-control" id="fMobile" name="mobile_no" maxlength="20"
                                       value="<?= auth_e($user['mobile_no'] ?? '') ?>" placeholder="08xxxxxxxxxx">
                            </div>
                        </div>
                        <?php if (!$isEdit) : ?>
                            <div class="alert alert-info small mb-0">
                                <i class="bi bi-shield-lock me-1"></i>Password sementara dibuat otomatis setelah disimpan
                                dan wajib diganti user saat login pertama.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ===== ROLE ===== -->
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header d-flex justify-content-between align-items-center gap-2">
                        <span class="fw-semibold"><i class="bi bi-shield-check me-1"></i>Role <small class="text-muted">(min. 1)</small></span>
                        <input type="text" class="form-control form-control-sm" id="fRoleFilter"
                               placeholder="Cari role..." style="max-width:180px" aria-label="Cari role">
                    </div>
                    <div class="card-body" style="max-height:430px; overflow:auto">
                        <?php foreach ($roles as $r) :
                            $rid = (int)$r['id']; ?>
                            <div class="form-check js-role-item">
                                <input class="form-check-input" type="checkbox" name="roles[]" id="role<?= $rid ?>"
                                       value="<?= $rid ?>" <?= in_array($rid, $userRoleIds, true) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="role<?= $rid ?>"><?= auth_e($r['kode']) ?></label>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$roles) : ?>
                            <div class="text-danger small">Belum ada role aktif di tm_role.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php require __DIR__ . '/view_temp_password.php'; ?>

<script>
/* ------------------------------------------------------------------
 | Submit form (AJAX) + validasi ringan (validasi utama tetap di server)
 ------------------------------------------------------------------ */
(function () {
    $(document).off('submit.userForm').on('submit.userForm', '#frmUser', function (e) {
        e.preventDefault();
        const $f = $(this), $btn = $('#btnUserSave');

        let err = '';
        if (!/^[A-Za-z0-9._-]{3,50}$/.test($.trim($f.find('[name=username]').val()))) {
            err = 'Username 3–50 karakter: huruf, angka, titik, minus, underscore.';
        } else if (!$.trim($f.find('[name=nama]').val())) {
            err = 'Nama wajib diisi.';
        } else if (!$f.find('[name="roles[]"]:checked').length) {
            err = 'Pilih minimal 1 role.';
        }
        if (err) { alert(err); return; }

        $btn.prop('disabled', true);
        userAction($f.serializeArray())
            .done(function (res) {
                if (res.temp_password) {
                    userShowTempPassword(res.username, res.temp_password, function () { openPage2('user', 'i'); });
                    return;
                }
                openPage2('user', 'i');
            })
            .always(function () { $btn.prop('disabled', false); });
    });

    $(document).off('keyup.userRole').on('keyup.userRole', '#fRoleFilter', function () {
        const key = $(this).val().toLowerCase();
        $('#frmUser .js-role-item').each(function () {
            $(this).toggle($(this).text().toLowerCase().indexOf(key) > -1);
        });
    });
})();
</script>