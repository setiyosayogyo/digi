<?php
/**
 * MODULE : Register Modul
 * FILE   : view_index.php  (LIST MODUL)
 * Data: $rows, $canWrite, $canFull, $protected, $accLabel, $msg
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;
$accClass = [ACC_READ => 'text-bg-secondary', ACC_WRITE => 'text-bg-info', ACC_FULL => 'text-bg-success'];
?>
<div class="container-fluid py-3" id="modRegModule">

    <!-- ===== ADDBAR ===== -->
    <div id="menu_addbar">
        <?php if ($canWrite) : ?>
            <button type="button" class="btn btn-sm btn-primary js-nav" data-modul="modul" data-menu="a">
                <i class="bi bi-plus-lg me-1"></i>Tambah Modul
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
                    <label for="modRegFilter" class="visually-hidden">Cari modul</label>
                    <input type="text" id="modRegFilter" class="form-control form-control-sm"
                           placeholder="Cari plant / group / modul / role ...">
                </div>
                <div class="col-md-8 text-md-end small text-muted pt-2 pt-md-0">Total: <?= count($rows) ?> modul</div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0 small" id="tblModReg">
                    <thead class="table-light">
                        <tr>
                            <th style="width:60px">Urut</th>
                            <th>Plant</th>
                            <th>Group</th>
                            <th>Modul</th>
                            <th>Directory</th>
                            <th>Layout</th>
                            <th>Status</th>
                            <th>Akses Role</th>
                            <th style="width:130px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r) :
                        $isProt = in_array($r['nama_modul'], $protected, true);
                        $active = ($r['status'] === 'active');
                        $akses  = $r['akses_list'] ? explode(';;', $r['akses_list']) : [];
                    ?>
                        <tr>
                            <td><?= (int)$r['urutan'] ?></td>
                            <td><?= auth_e($r['plant_id']) ?></td>
                            <td><?= auth_e($r['group']) ?></td>
                            <td>
                                <i class="bi <?= auth_e($r['icon']) ?> me-1"></i><strong><?= auth_e($r['title']) ?></strong>
                                <div class="text-muted"><?= auth_e($r['nama_modul']) ?>
                                    <?php if ($isProt) : ?><span class="badge bg-dark ms-1">sistem</span><?php endif; ?>
                                </div>
                            </td>
                            <td><code><?= auth_e($r['directory']) ?></code></td>
                            <td>
                                <div>S: <?= auth_e($r['sidebar'] ?? '—') ?></div>
                                <div>N: <?= auth_e($r['navbar'] ?? '—') ?></div>
                            </td>
                            <td>
                                <span class="badge <?= $active ? 'bg-success' : 'bg-secondary' ?>"><?= $active ? 'Aktif' : 'Nonaktif' ?></span>
                                <?php if ((int)$r['hidden'] === 1) : ?><span class="badge bg-warning text-dark">Hidden</span><?php endif; ?>
                            </td>
                            <td>
                                <?php foreach ($akses as $a) :
                                    [$kode, $lv] = array_pad(explode('|', $a, 2), 2, 0);
                                    $lv = (int)$lv; ?>
                                    <span class="badge <?= $accClass[$lv] ?? 'text-bg-light' ?> mb-1"><?= auth_e($kode) ?>: <?= auth_e($accLabel[$lv] ?? '?') ?></span>
                                <?php endforeach; ?>
                                <?php if (!$akses) : ?><span class="text-danger">Belum ada role</span><?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <?php if ($canWrite) : ?>
                                        <button type="button" class="btn btn-outline-primary js-nav" title="Edit"
                                                data-modul="modul" data-menu="e" data-id="<?= (int)$r['id'] ?>">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary js-modreg-act"
                                                title="<?= $active ? 'Nonaktifkan' : 'Aktifkan' ?>" data-do="toggle_status"
                                                data-id="<?= (int)$r['id'] ?>" data-name="<?= auth_e($r['nama_modul']) ?>"
                                                <?= $isProt ? 'disabled' : '' ?>>
                                            <i class="bi <?= $active ? 'bi-toggle-on' : 'bi-toggle-off' ?>"></i>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($canFull) : ?>
                                        <button type="button" class="btn btn-outline-danger js-modreg-act" title="Hapus"
                                                data-do="delete" data-id="<?= (int)$r['id'] ?>" data-name="<?= auth_e($r['nama_modul']) ?>"
                                                <?= $isProt ? 'disabled' : '' ?>>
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
        </div>
    </div>
</div>

<?php require __DIR__ . '/view_js.php'; ?>

<script>
(function () {
    const CONFIRM = {
        toggle_status: 'Ubah status modul "%s"?\nModul nonaktif hilang dari sidebar semua user.',
        delete       : 'Hapus modul "%s" beserta seluruh pengaturan aksesnya?'
    };

    $(document).off('click.modRegAct').on('click.modRegAct', '#modRegModule .js-modreg-act', function () {
        const $b = $(this), act = String($b.data('do'));
        if (!confirm((CONFIRM[act] || 'Lanjutkan?').replace('%s', String($b.data('name'))))) return;
        $b.prop('disabled', true);
        modRegAction({ do: act, id: String($b.data('id')) })
            .done(function () { window.location.reload(); })      // reload penuh: sidebar ikut ter-update
            .always(function () { $b.prop('disabled', false); });
    });

    $(document).off('keyup.modRegFilter').on('keyup.modRegFilter', '#modRegFilter', function () {
        const key = $(this).val().toLowerCase();
        $('#tblModReg tbody tr').each(function () {
            $(this).toggle($(this).text().toLowerCase().indexOf(key) > -1);
        });
    });
})();
</script>