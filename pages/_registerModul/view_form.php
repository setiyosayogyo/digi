<?php
/**
 * MODULE : Register Modul
 * FILE   : view_form.php  (TAMBAH / EDIT + HAK AKSES ROLE)
 * Data: $mode, $m, $roleAcc, $roles, $groups, $plants, $dirs, $sidebars, $navbars, $icons, $accLabel, $isProtect
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;
$isEdit   = ($mode === 'edit');
$accBtn   = [0 => 'secondary', ACC_READ => 'secondary', ACC_WRITE => 'info', ACC_FULL => 'success'];
$dirFound = ($m['directory'] === '' || in_array($m['directory'], $dirs, true));
?>
<div class="container-fluid py-3" id="modRegModule">

    <!-- ===== ADDBAR ===== -->
    <div id="menu_addbar">
        <button type="button" class="btn btn-sm btn-secondary js-nav" data-modul="modul" data-menu="i">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </button>
        <button type="submit" form="frmModReg" class="btn btn-sm btn-primary" id="btnModRegSave">
            <i class="bi bi-save me-1"></i>Simpan
        </button>
    </div>

    <h5 class="mb-3"><?= $isEdit ? 'Edit Modul' : 'Tambah Modul' ?></h5>

    <?php if ($isProtect) : ?>
        <div class="alert alert-info py-2 small"><i class="bi bi-info-circle me-1"></i>
            Modul sistem: tidak bisa dinonaktifkan/dihapus<?= $m['nama_modul'] === 'modul' ? ', dan ADMINISTRATOR wajib Full' : '' ?>.
        </div>
    <?php endif; ?>
    <?php if (!$dirFound) : ?>
        <div class="alert alert-warning py-2 small"><i class="bi bi-exclamation-triangle me-1"></i>
            Folder <code><?= auth_e($m['directory']) ?></code> tidak ditemukan di <code>pages/</code>. Pilih directory yang valid sebelum menyimpan.
        </div>
    <?php endif; ?>

    <form id="frmModReg" novalidate autocomplete="off">
        <input type="hidden" name="do" value="save">
        <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">

        <div class="row g-3">
            <!-- ===== DATA MODUL ===== -->
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header fw-semibold"><i class="bi bi-grid-3x3-gap me-1"></i>Data Modul</div>
                    <div class="card-body">
                        <div class="row g-2">
                            <div class="col-md-4 mb-3">
                                <label for="fPlant" class="form-label">Plant <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" id="fPlant" name="plant_id" maxlength="10"
                                       list="dlPlant" value="<?= auth_e($m['plant_id']) ?>" required>
                                <datalist id="dlPlant">
                                    <?php foreach ($plants as $p) : ?><option value="<?= auth_e($p) ?>"><?php endforeach; ?>
                                </datalist>
                            </div>
                            <div class="col-md-8 mb-3">
                                <label for="fGroup" class="form-label">Group (grup sidebar) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="fGroup" name="group" maxlength="50"
                                       list="dlGroup" value="<?= auth_e($m['group']) ?>" placeholder="administrator / quality / ..." required>
                                <datalist id="dlGroup">
                                    <?php foreach ($groups as $g) : ?><option value="<?= auth_e($g) ?>"><?php endforeach; ?>
                                </datalist>
                                <div class="form-text">Group <code>public</code> tidak tampil sebagai menu di sidebar.</div>
                            </div>
                        </div>

                        <div class="row g-2">
                            <div class="col-md-6 mb-3">
                                <label for="fNama" class="form-label">Nama Modul (unik) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="fNama" name="nama_modul" maxlength="50"
                                       value="<?= auth_e($m['nama_modul']) ?>" <?= $isEdit ? 'readonly' : 'required' ?>>
                                <div class="form-text"><?= $isEdit ? 'Tidak bisa diubah (dipakai di tombol data-modul).' : 'huruf kecil, angka, underscore.' ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="fTitle" class="form-label">Title (nama di sidebar) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="fTitle" name="title" maxlength="100"
                                       value="<?= auth_e($m['title']) ?>" required>
                            </div>
                        </div>

                        <div class="row g-2">
                            <div class="col-md-8 mb-3">
                                <label for="fIcon" class="form-label">Icon</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i id="fIconPreview" class="bi <?= auth_e($m['icon']) ?>"></i></span>
                                    <select class="form-select" id="fIcon" name="icon">
                                        <?php foreach ($icons as $cls => $label) : ?>
                                            <option value="<?= auth_e($cls) ?>" <?= $m['icon'] === $cls ? 'selected' : '' ?>><?= auth_e($label . ' (' . $cls . ')') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="fUrutan" class="form-label">Urutan</label>
                                <input type="number" class="form-control" id="fUrutan" name="urutan" min="1" max="9999"
                                       value="<?= (int)$m['urutan'] ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="fDir" class="form-label">Directory (folder di <code>pages/</code>) <span class="text-danger">*</span></label>
                            <select class="form-select" id="fDir" name="directory" required>
                                <option value="">— pilih folder —</option>
                                <?php foreach ($dirs as $d) : ?>
                                    <option value="<?= auth_e($d) ?>" <?= $m['directory'] === $d ? 'selected' : '' ?>><?= auth_e($d) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Hanya folder yang berisi <code>index.php</code>.</div>
                        </div>

                        <div class="row g-2">
                            <div class="col-md-6 mb-3">
                                <label for="fSidebar" class="form-label">Sidebar saat modul terbuka</label>
                                <select class="form-select" id="fSidebar" name="sidebar">
                                    <option value="">— tanpa sidebar —</option>
                                    <?php foreach ($sidebars as $f) : ?>
                                        <option value="<?= auth_e($f) ?>" <?= ($m['sidebar'] ?? '') === $f ? 'selected' : '' ?>><?= auth_e($f) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="fNavbar" class="form-label">Navbar saat modul terbuka</label>
                                <select class="form-select" id="fNavbar" name="navbar">
                                    <option value="">— tanpa navbar —</option>
                                    <?php foreach ($navbars as $f) : ?>
                                        <option value="<?= auth_e($f) ?>" <?= ($m['navbar'] ?? '') === $f ? 'selected' : '' ?>><?= auth_e($f) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row g-2">
                            <div class="col-md-6 mb-2">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="fHidden" name="hidden" value="1" <?= (int)$m['hidden'] === 1 ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="fHidden">Sembunyikan dari menu sidebar</label>
                                </div>
                                <div class="form-text">Tetap bisa dibuka lewat tombol <code>js-nav</code>.</div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label for="fStatus" class="form-label">Status</label>
                                <select class="form-select" id="fStatus" name="status" <?= $isProtect ? 'disabled' : '' ?>>
                                    <option value="active"   <?= $m['status'] === 'active'   ? 'selected' : '' ?>>Aktif</option>
                                    <option value="inactive" <?= $m['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===== HAK AKSES ROLE ===== -->
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="fw-semibold"><i class="bi bi-shield-check me-1"></i>Hak Akses Role</span>
                        <div class="d-flex gap-1 align-items-center">
                            <input type="text" class="form-control form-control-sm" id="fRoleFilter" placeholder="Cari role..."
                                   style="max-width:150px" aria-label="Cari role">
                            <div class="btn-group btn-group-sm" role="group" aria-label="Set semua role">
                                <button type="button" class="btn btn-outline-secondary js-acc-all" data-lv="0" title="Kosongkan semua">—</button>
                                <button type="button" class="btn btn-outline-secondary js-acc-all" data-lv="1" title="Semua Read">R</button>
                                <button type="button" class="btn btn-outline-success js-acc-all" data-lv="3" title="Semua Full">F</button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0" style="max-height:520px; overflow:auto">
                        <table class="table table-sm align-middle mb-0">
                            <tbody>
                            <?php foreach ($roles as $r) :
                                $rid = (int)$r['id'];
                                $cur = (int)($roleAcc[$rid] ?? 0); ?>
                                <tr class="js-role-row">
                                    <td class="ps-3"><?= auth_e($r['kode']) ?></td>
                                    <td class="text-end pe-3">
                                        <div class="btn-group btn-group-sm" role="group" aria-label="Akses <?= auth_e($r['kode']) ?>">
                                            <?php foreach ($accLabel as $lv => $lb) :
                                                $iid = 'acc' . $rid . '_' . $lv; ?>
                                                <input type="radio" class="btn-check" name="akses[<?= $rid ?>]" id="<?= $iid ?>"
                                                       value="<?= (int)$lv ?>" autocomplete="off" <?= $cur === (int)$lv ? 'checked' : '' ?>>
                                                <label class="btn btn-outline-<?= $accBtn[$lv] ?>" for="<?= $iid ?>"><?= auth_e($lb) ?></label>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer small text-muted">
                        <strong>—</strong> tidak bisa akses · <strong>Read</strong> lihat · <strong>Write</strong> tambah/edit · <strong>Full</strong> + hapus
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php require __DIR__ . '/view_js.php'; ?>

<script>
(function () {
    $(document).off('change.modRegIcon').on('change.modRegIcon', '#fIcon', function () {
        document.getElementById('fIconPreview').className = 'bi ' + this.value;   // value dari whitelist server
    });

    $(document).off('click.modRegAll').on('click.modRegAll', '#modRegModule .js-acc-all', function () {
        const lv = String($(this).data('lv'));
        $('#frmModReg .js-role-row:visible input[type=radio][value="' + lv + '"]').prop('checked', true);
    });

    $(document).off('keyup.modRegRole').on('keyup.modRegRole', '#fRoleFilter', function () {
        const key = $(this).val().toLowerCase();
        $('#frmModReg .js-role-row').each(function () {
            $(this).toggle($(this).text().toLowerCase().indexOf(key) > -1);
        });
    });

    $(document).off('submit.modRegForm').on('submit.modRegForm', '#frmModReg', function (e) {
        e.preventDefault();
        const $f = $(this), $btn = $('#btnModRegSave');

        let err = '';
        if (!/^[a-z0-9_]{2,50}$/.test($.trim($f.find('[name=nama_modul]').val())))  err = 'Nama modul: huruf kecil, angka, underscore (2–50).';
        else if (!$.trim($f.find('[name=title]').val()))                            err = 'Title wajib diisi.';
        else if (!$f.find('[name=directory]').val())                                err = 'Pilih directory.';
        else if (!$f.find('input[name^="akses["]:checked').filter(function () { return this.value !== '0'; }).length)
                                                                                    err = 'Atur minimal 1 role yang bisa mengakses.';
        if (err) { alert(err); return; }

        $btn.prop('disabled', true);
        modRegAction($f.serializeArray())
            .done(function () { window.location.reload(); })     // reload penuh: sidebar ikut ter-update
            .always(function () { $btn.prop('disabled', false); });
    });
})();
</script>