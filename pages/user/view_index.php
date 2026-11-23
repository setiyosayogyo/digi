<?php
/**
 * MODULE : User
 * FILE   : view_index.php  (LIST USER)
 * ✅ View TIDAK hit DB. Data: $users, $myPid, $msg dari controller->index()
 * ✅ Addbar digabung di view (#menu_addbar dipindah ke header oleh view.php)
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;
?>
<div class="container-fluid py-3" id="userModule">

    <!-- ===== ADDBAR ===== -->
    <div id="menu_addbar">
        <button type="button" class="btn btn-sm btn-primary js-nav" data-modul="user" data-menu="a">
            <i class="bi bi-person-plus me-1"></i>Tambah User
        </button>
    </div>

    <?php if (!empty($msg)) : ?>
        <div class="alert alert-success alert-dismissible fade show py-2 small">
            <i class="bi bi-check-circle me-1"></i><?= auth_e($msg) ?>
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="userFilter" class="visually-hidden">Cari user</label>
                    <input type="text" id="userFilter" class="form-control form-control-sm"
                           placeholder="Cari username / nama / NIK / role ...">
                </div>
                <div class="col-md-8 text-md-end small text-muted pt-2 pt-md-0">
                    Total: <?= count($users) ?> user
                </div>
            </div>

            <?php if ($users) : ?>
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover align-middle mb-0" id="tblUser">
                    <thead class="table-light">
                        <tr>
                            <th style="width:50px">No</th>
                            <th>Username</th>
                            <th>Nama</th>
                            <th>NIK</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th style="width:110px">Status</th>
                            <th style="width:150px">Login terakhir</th>
                            <th style="width:170px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($users as $i => $u) :
                        $self   = ($u['public_id'] === $myPid);
                        $active = ($u['status'] === 'active');
                        $roles  = $u['roles'] ? explode('|', $u['roles']) : [];
                    ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <?= auth_e($u['username']) ?>
                                <?php if ($self) : ?><span class="badge bg-info ms-1">Anda</span><?php endif; ?>
                            </td>
                            <td><?= auth_e($u['nama']) ?></td>
                            <td><?= auth_e($u['nik'] ?? '') ?></td>
                            <td><?= auth_e($u['email'] ?? '') ?></td>
                            <td>
                                <?php foreach ($roles as $r) : ?>
                                    <span class="badge text-bg-secondary mb-1"><?= auth_e($r) ?></span>
                                <?php endforeach; ?>
                                <?php if (!$roles) : ?><span class="text-danger small">Belum ada role</span><?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $active ? 'bg-success' : 'bg-secondary' ?>"><?= $active ? 'Aktif' : 'Nonaktif' ?></span>
                                <?php if ((int)$u['is_locked'] === 1) : ?><span class="badge bg-danger">Terkunci</span><?php endif; ?>
                                <?php if ((int)$u['must_change_password'] === 1) : ?><span class="badge bg-warning text-dark">Wajib ganti PW</span><?php endif; ?>
                            </td>
                            <td class="small"><?= auth_e($u['last_login_at'] ?? '-') ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-primary js-nav" title="Edit & Role"
                                            data-modul="user" data-menu="e" data-id="<?= auth_e($u['public_id']) ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-warning js-user-act" title="Reset password"
                                            data-do="reset_password" data-id="<?= auth_e($u['public_id']) ?>"
                                            data-name="<?= auth_e($u['username']) ?>" <?= $self ? 'disabled' : '' ?>>
                                        <i class="bi bi-key"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary js-user-act"
                                            title="<?= $active ? 'Nonaktifkan' : 'Aktifkan' ?>"
                                            data-do="toggle_status" data-id="<?= auth_e($u['public_id']) ?>"
                                            data-name="<?= auth_e($u['username']) ?>" <?= $self ? 'disabled' : '' ?>>
                                        <i class="bi <?= $active ? 'bi-toggle-on' : 'bi-toggle-off' ?>"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger js-user-act" title="Hapus"
                                            data-do="delete" data-id="<?= auth_e($u['public_id']) ?>"
                                            data-name="<?= auth_e($u['username']) ?>" <?= $self ? 'disabled' : '' ?>>
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else : ?>
                <div class="alert alert-warning mb-0">Belum ada data user.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/view_temp_password.php'; ?>

<script>
/* ------------------------------------------------------------------
 | Aksi baris: reset password / aktif-nonaktif / hapus
 | Event delegation + namespace supaya tidak dobel saat modul di-load ulang
 ------------------------------------------------------------------ */
(function () {
    const CONFIRM = {
        reset_password: 'Reset password user "%s"?\nPassword lama tidak berlaku dan user akan ter-logout.',
        toggle_status : 'Ubah status aktif user "%s"?',
        delete        : 'Hapus user "%s"?\nUser tidak bisa login lagi.'
    };

    $(document).off('click.userAct').on('click.userAct', '#userModule .js-user-act', function () {
        const $b = $(this), act = String($b.data('do')), name = String($b.data('name'));
        if (!confirm((CONFIRM[act] || 'Lanjutkan?').replace('%s', name))) return;

        $b.prop('disabled', true);
        userAction({ do: act, id: String($b.data('id')) })
            .done(function (res) {
                if (res.temp_password) {
                    userShowTempPassword(res.username, res.temp_password, function () { openPage2('user', 'i'); });
                    return;
                }
                openPage2('user', 'i');
            })
            .always(function () { $b.prop('disabled', false); });
    });

    $(document).off('keyup.userFilter').on('keyup.userFilter', '#userFilter', function () {
        const key = $(this).val().toLowerCase();
        $('#tblUser tbody tr').each(function () {
            $(this).toggle($(this).text().toLowerCase().indexOf(key) > -1);
        });
    });
})();
</script>