<?php
/**
 * MODULE : Role
 * FILE   : view_index.php  (LIST ROLE)
 * Data: $rows, $canWrite, $canFull, $protected, $msg
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;
$mod = RoleController::SELF_MODUL;
?>
<div class="container-fluid py-3" id="roleModule">

    <!-- ===== ADDBAR ===== -->
    <div id="menu_addbar">
        <?php if ($canWrite) : ?>
            <button type="button" class="btn btn-sm btn-primary js-nav" data-modul="<?= auth_e($mod) ?>" data-menu="a">
                <i class="bi bi-plus-lg me-1"></i>Tambah Role
            </button>
        <?php endif; ?>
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
                    <label for="roleFilter" class="visually-hidden">Cari role</label>
                    <input type="text" id="roleFilter" class="form-control form-control-sm" placeholder="Cari kode / nama ...">
                </div>
                <div class="col-md-8 text-md-end small text-muted pt-2 pt-md-0">Total: <?= count($rows) ?> role</div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover align-middle mb-0" id="tblRole">
                    <thead class="table-light">
                        <tr>
                            <th style="width:50px">No</th>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th style="width:90px" class="text-center">User</th>
                            <th style="width:90px" class="text-center">Modul</th>
                            <th style="width:100px">Status</th>
                            <th style="width:130px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $i => $r) :
                        $isProt = in_array($r['kode'], $protected, true);
                        $active = ($r['status'] === 'active');
                    ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <strong><?= auth_e($r['kode']) ?></strong>
                                <?php if ($isProt) : ?><span class="badge bg-dark ms-1">sistem</span><?php endif; ?>
                            </td>
                            <td><?= auth_e($r['nama'] ?? '') ?></td>
                            <td class="text-center"><?= (int)$r['n_user'] ?></td>
                            <td class="text-center"><?= (int)$r['n_modul'] ?></td>
                            <td>
                                <span class="badge <?= $active ? 'bg-success' : 'bg-secondary' ?>"><?= $active ? 'Aktif' : 'Nonaktif' ?></span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-primary js-nav"
                                            title="<?= $canWrite ? 'Edit / Detail' : 'Detail' ?>"
                                            data-modul="<?= auth_e($mod) ?>" data-menu="e" data-id="<?= (int)$r['id'] ?>">
                                        <i class="bi <?= $canWrite ? 'bi-pencil' : 'bi-eye' ?>"></i>
                                    </button>
                                    <?php if ($canWrite) : ?>
                                        <button type="button" class="btn btn-outline-secondary js-role-act"
                                                title="<?= $active ? 'Nonaktifkan' : 'Aktifkan' ?>" data-do="toggle_status"
                                                data-id="<?= (int)$r['id'] ?>" data-name="<?= auth_e($r['kode']) ?>"
                                                <?= $isProt ? 'disabled' : '' ?>>
                                            <i class="bi <?= $active ? 'bi-toggle-on' : 'bi-toggle-off' ?>"></i>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($canFull) : ?>
                                        <button type="button" class="btn btn-outline-danger js-role-act" title="Hapus"
                                                data-do="delete" data-id="<?= (int)$r['id'] ?>" data-name="<?= auth_e($r['kode']) ?>"
                                                <?= ($isProt || $r['n_user'] > 0 || $r['n_modul'] > 0) ? 'disabled' : '' ?>>
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="small text-muted mt-2">Tombol hapus hanya aktif untuk role yang tidak dipakai user maupun modul (modul Home tidak dihitung).</div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/view_js.php'; ?>

<script>
(function () {
    const CONFIRM = {
        toggle_status: 'Ubah status role "%s"?\nUser dengan role ini kehilangan akses modul terkait jika dinonaktifkan.',
        delete       : 'Hapus role "%s"?'
    };

    $(document).off('click.roleAct').on('click.roleAct', '#roleModule .js-role-act', function () {
        const $b = $(this), act = String($b.data('do'));
        if (!confirm((CONFIRM[act] || 'Lanjutkan?').replace('%s', String($b.data('name'))))) return;
        $b.prop('disabled', true);
        roleAction({ do: act, id: String($b.data('id')) })
            .done(function () { openPage2(<?= json_encode($mod) ?>, 'i'); })
            .always(function () { $b.prop('disabled', false); });
    });

    $(document).off('keyup.roleFilter').on('keyup.roleFilter', '#roleFilter', function () {
        const key = $(this).val().toLowerCase();
        $('#tblRole tbody tr').each(function () {
            $(this).toggle($(this).text().toLowerCase().indexOf(key) > -1);
        });
    });
})();
</script>