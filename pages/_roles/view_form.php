<?php
/**
 * MODULE : Role
 * FILE   : view_form.php  (TAMBAH / EDIT / DETAIL)
 * Data: $mode, $role, $users, $moduls, $isProtect, $canWrite, $accLabel
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;
$isEdit   = ($mode === 'edit');
$mod      = RoleController::SELF_MODUL;
$ro       = !$canWrite;                                   // read-only (akses Read)
$accClass = [ACC_READ => 'text-bg-secondary', ACC_WRITE => 'text-bg-info', ACC_FULL => 'text-bg-success'];
?>
<div class="container-fluid py-3" id="roleModule">

    <!-- ===== ADDBAR ===== -->
    <div id="menu_addbar">
        <button type="button" class="btn btn-sm btn-secondary js-nav" data-modul="<?= auth_e($mod) ?>" data-menu="i">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </button>
        <?php if (!$ro) : ?>
            <button type="submit" form="frmRole" class="btn btn-sm btn-primary" id="btnRoleSave">
                <i class="bi bi-save me-1"></i>Simpan
            </button>
        <?php endif; ?>
    </div>

    <h5 class="mb-3"><?= !$isEdit ? 'Tambah Role' : ($ro ? 'Detail Role' : 'Edit Role') ?></h5>

    <?php if ($isProtect) : ?>
        <div class="alert alert-info py-2 small"><i class="bi bi-info-circle me-1"></i>
            Role sistem: tidak bisa dinonaktifkan atau dihapus.
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <!-- ===== DATA ROLE ===== -->
        <div class="col-lg-4">
            <form id="frmRole" class="card shadow-sm h-100" novalidate autocomplete="off">
                <input type="hidden" name="do" value="save">
                <input type="hidden" name="id" value="<?= (int)$role['id'] ?>">
                <div class="card-header fw-semibold"><i class="bi bi-shield-lock me-1"></i>Data Role</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="fKode" class="form-label">Kode <span class="text-danger">*</span></label>
                        <input type="text" class="form-control text-uppercase" id="fKode" name="kode" maxlength="50"
                               value="<?= auth_e($role['kode']) ?>" <?= $isEdit ? 'readonly' : 'required' ?>>
                        <div class="form-text"><?= $isEdit ? 'Kode tidak bisa diubah.' : 'Contoh: QUALITY STAFF. Huruf besar, angka, spasi, _ atau -.' ?></div>
                    </div>
                    <div class="mb-3">
                        <label for="fNama" class="form-label">Nama <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="fNama" name="nama" maxlength="100"
                               value="<?= auth_e($role['nama'] ?? '') ?>" <?= $ro ? 'readonly' : 'required' ?>>
                    </div>
                    <div class="mb-0">
                        <label for="fStatus" class="form-label">Status</label>
                        <select class="form-select" id="fStatus" name="status" <?= ($ro || $isProtect) ? 'disabled' : '' ?>>
                            <option value="active"   <?= $role['status'] === 'active'   ? 'selected' : '' ?>>Aktif</option>
                            <option value="inactive" <?= $role['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                </div>
            </form>
        </div>

        <?php if ($isEdit) : ?>
        <!-- ===== USER DENGAN ROLE INI ===== -->
        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-semibold"><i class="bi bi-people me-1"></i>User (<?= count($users) ?>)</div>
                <div class="card-body p-0" style="max-height:420px; overflow:auto">
                    <ul class="list-group list-group-flush small">
                        <?php foreach ($users as $u) : ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><?= auth_e($u['nama']) ?> <span class="text-muted">(<?= auth_e($u['username']) ?>)</span></span>
                                <?php if ($u['status'] !== 'active') : ?><span class="badge bg-secondary">Nonaktif</span><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                        <?php if (!$users) : ?><li class="list-group-item text-muted">Belum ada user.</li><?php endif; ?>
                    </ul>
                </div>
                <div class="card-footer small text-muted">Atur role user di modul <strong>User</strong>.</div>
            </div>
        </div>

        <!-- ===== MODUL YANG BISA DIAKSES ===== -->
        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-semibold"><i class="bi bi-grid-3x3-gap me-1"></i>Akses Modul (<?= count($moduls) ?>)</div>
                <div class="card-body p-0" style="max-height:420px; overflow:auto">
                    <ul class="list-group list-group-flush small">
                        <?php foreach ($moduls as $m) :
                            $lv = (int)$m['akses']; ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>
                                    <i class="bi <?= auth_e($m['icon']) ?> me-1"></i><?= auth_e($m['title']) ?>
                                    <span class="text-muted">· <?= auth_e($m['plant_id'] . ' / ' . $m['group']) ?></span>
                                    <?php if ($m['status'] !== 'active') : ?><span class="badge bg-secondary">Nonaktif</span><?php endif; ?>
                                </span>
                                <span class="badge <?= $accClass[$lv] ?? 'text-bg-light' ?>"><?= auth_e($accLabel[$lv] ?? '?') ?></span>
                            </li>
                        <?php endforeach; ?>
                        <?php if (!$moduls) : ?><li class="list-group-item text-muted">Belum ada akses modul.</li><?php endif; ?>
                    </ul>
                </div>
                <div class="card-footer small text-muted">Atur akses di modul <strong>Modul</strong>.</div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/view_js.php'; ?>

<script>
(function () {
    $(document).off('input.roleKode').on('input.roleKode', '#fKode:not([readonly])', function () {
        this.value = this.value.toUpperCase();
    });

    $(document).off('submit.roleForm').on('submit.roleForm', '#frmRole', function (e) {
        e.preventDefault();
        const $f = $(this), $btn = $('#btnRoleSave');

        let err = '';
        if (!/^[A-Z0-9][A-Z0-9 _-]{1,49}$/.test($.trim($f.find('[name=kode]').val()))) err = 'Kode 2–50 karakter: huruf besar, angka, spasi, _ atau -.';
        else if (!$.trim($f.find('[name=nama]').val()))                              err = 'Nama wajib diisi.';
        if (err) { alert(err); return; }

        $btn.prop('disabled', true);
        roleAction($f.serializeArray())
            .done(function () { openPage2(<?= json_encode($mod) ?>, 'i'); })
            .always(function () { $btn.prop('disabled', false); });
    });
})();
</script>