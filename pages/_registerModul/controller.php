<?php
/**
 * MODULE : Register Modul
 * FILE   : controller.php
 * TABLE  : tm_modul, tm_modul_role, tm_role
 *
 * ✅ ATURAN KERAS:
 * - NO query SQL di controller
 * - Level akses modul ini: Read = lihat | Write = tambah/edit/aktif-nonaktif | Full = hapus
 * - directory / sidebar / navbar HARUS dari hasil scan folder server (anti LFI)
 * - Modul sistem (home, modul) tidak bisa dihapus / dinonaktifkan,
 *   dan role ADMINISTRATOR wajib Full di modul 'modul' (anti lock-out)
 *
 * METHOD TAMPILAN : index() | add() | edit($id)
 * METHOD AKSI     : handle($do) → save | toggleStatus | delete
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;

require_once __DIR__ . '/model.php';

class RegisterModulController
{
    const SELF_MODUL  = 'modul';
    const PROTECTED   = ['home', 'modul'];
    const ADMIN_ROLE  = 'ADMINISTRATOR';
    const ACC_LABEL   = [0 => '—', ACC_READ => 'Read', ACC_WRITE => 'Write', ACC_FULL => 'Full'];
    const ICONS = [
        'bi-circle'              => 'Default',
        'bi-house-door'          => 'Home',
        'bi-speedometer2'        => 'Dashboard',
        'bi-grid-3x3-gap'        => 'Modul / Grid',
        'bi-people'              => 'User',
        'bi-person-badge'        => 'Karyawan',
        'bi-shield-lock'         => 'Security / Role',
        'bi-gear'                => 'Setting',
        'bi-sliders'             => 'Parameter / Target',
        'bi-building'            => 'Plant',
        'bi-diagram-3'           => 'Struktur / Proses',
        'bi-graph-up'            => 'KPI / Trend',
        'bi-bar-chart-line'      => 'Report',
        'bi-pie-chart'           => 'Analisa',
        'bi-calendar3'           => 'Kalender',
        'bi-calendar-check'      => 'Jadwal / Milestone',
        'bi-clipboard-check'     => 'Checklist',
        'bi-clipboard-data'      => 'Data Harian',
        'bi-check2-square'       => 'Release / Approval',
        'bi-patch-check'         => 'Quality',
        'bi-box-seam'            => 'Stok / Material',
        'bi-boxes'               => 'Inventory',
        'bi-truck'               => 'Logistik / Shipment',
        'bi-cart'                => 'Purchasing',
        'bi-cash-coin'           => 'Finance / Cost',
        'bi-tools'               => 'Engineering',
        'bi-wrench-adjustable'   => 'Maintenance',
        'bi-lightning-charge'    => 'Utility / Energi',
        'bi-droplet'             => 'Water',
        'bi-thermometer-half'    => 'Suhu / Sensor',
        'bi-heart-pulse'         => 'SHE',
        'bi-exclamation-triangle'=> 'Issue / Safety',
        'bi-mortarboard'         => 'Training',
        'bi-journal-text'        => 'Logbook',
        'bi-file-earmark-text'   => 'Dokumen',
        'bi-qr-code-scan'        => 'Scan QR',
        'bi-database'            => 'Master Data',
        'bi-list-task'           => 'Task / Action Plan',
        'bi-kanban'              => 'Board',
        'bi-bell'                => 'Notifikasi',
        'bi-printer'             => 'Cetak',
    ];

    private $model;
    private $me;
    private $acc;

    public function __construct($mysqli)
    {
        $this->model = new RegisterModulModel($mysqli);
        $this->me    = (int)auth_user('user_id');
        $this->acc   = app_access(self::SELF_MODUL);
    }

    /* =================================================================
     | TAMPILAN
     ================================================================= */
    public function index()
    {
        if ($this->deniedView(ACC_READ)) return;
        $rows      = $this->model->getAll();
        $canWrite  = $this->acc >= ACC_WRITE;
        $canFull   = $this->acc >= ACC_FULL;
        $protected = self::PROTECTED;
        $accLabel  = self::ACC_LABEL;
        $msg       = auth_flash('mod_msg');
        require __DIR__ . '/view_index.php';
    }

    public function add()
    {
        if ($this->deniedView(ACC_WRITE)) return;
        $mode = 'add';
        $m = [
            'id' => 0, 'plant_id' => APP_PLANT, 'group' => '', 'nama_modul' => '', 'title' => '',
            'icon' => 'bi-circle', 'directory' => '', 'sidebar' => 'sidebar.php', 'navbar' => 'navbar_blank.php',
            'urutan' => 100, 'hidden' => 0, 'status' => 'active',
        ];
        $adminRid = $this->model->getRoleIdByKode(self::ADMIN_ROLE);
        $roleAcc  = $adminRid ? [$adminRid => ACC_FULL] : [];
        $this->renderForm($mode, $m, $roleAcc);
    }

    public function edit($id)
    {
        if ($this->deniedView(ACC_WRITE)) return;
        $id = ctype_digit((string)$id) ? (int)$id : 0;
        $m  = $id ? $this->model->findById($id) : null;
        if (!$m) {
            echo '<div class="alert alert-warning m-3">Modul tidak ditemukan.</div>';
            return;
        }
        $this->renderForm('edit', $m, $this->model->getAccess($id));
    }

    private function renderForm(string $mode, array $m, array $roleAcc)
    {
        $roles      = $this->model->getActiveRoles();
        $groups     = $this->model->getGroups();
        $plants     = $this->model->getPlants();
        $dirs       = $this->listDirs();
        $sidebars   = $this->listLayout('sidebar');
        $navbars    = $this->listLayout('navbar');
        $icons      = self::ICONS;
        $accLabel   = self::ACC_LABEL;
        $isProtect  = in_array($m['nama_modul'], self::PROTECTED, true);
        require __DIR__ . '/view_form.php';
    }

    /* =================================================================
     | AKSI (AJAX → JSON)
     ================================================================= */
    public function handle(string $do)
    {
        switch ($do) {
            case 'save':          $this->need(ACC_WRITE); $this->save();         break;
            case 'toggle_status': $this->need(ACC_WRITE); $this->toggleStatus(); break;
            case 'delete':        $this->need(ACC_FULL);  $this->delete();       break;
        }
        $this->json(400, false, 'Aksi tidak dikenal.');
    }

    /* ---------- 1. SIMPAN ---------- */
    private function save()
    {
        $id  = $this->idFromPost(false);
        $old = $id ? $this->model->findById($id) : null;
        if ($id && !$old) $this->json(404, false, 'Modul tidak ditemukan.');

        $in = [
            'plant_id'   => strtoupper(trim((string)($_POST['plant_id'] ?? ''))),
            'group'      => strtolower(trim(preg_replace('/\s+/', ' ', (string)($_POST['group'] ?? '')))),
            'nama_modul' => $old ? $old['nama_modul'] : strtolower(trim((string)($_POST['nama_modul'] ?? ''))),
            'title'      => trim(preg_replace('/\s+/u', ' ', (string)($_POST['title'] ?? ''))),
            'icon'       => (string)($_POST['icon'] ?? 'bi-circle'),
            'directory'  => (string)($_POST['directory'] ?? ''),
            'sidebar'    => (string)($_POST['sidebar'] ?? ''),
            'navbar'     => (string)($_POST['navbar'] ?? ''),
            'urutan'     => (int)($_POST['urutan'] ?? 100),
            'hidden'     => !empty($_POST['hidden']) ? 1 : 0,
            'status'     => (($_POST['status'] ?? 'active') === 'inactive') ? 'inactive' : 'active',
        ];
        $isProtect = in_array($in['nama_modul'], self::PROTECTED, true);
        if ($isProtect) $in['status'] = 'active';               // modul sistem selalu aktif

        $access = $this->parseAccess($_POST['akses'] ?? []);

        if ($err = $this->validate($in, $access, $id)) $this->json(422, false, $err);

        // -- anti lock-out: ADMINISTRATOR wajib Full di modul 'modul'
        if ($in['nama_modul'] === self::SELF_MODUL) {
            $adminRid = $this->model->getRoleIdByKode(self::ADMIN_ROLE);
            if (!$adminRid || ($access[$adminRid] ?? 0) !== ACC_FULL) {
                $this->json(422, false, 'Role ADMINISTRATOR wajib punya akses Full di modul ini.');
            }
        }

        $data = $in;
        $data['sidebar'] = $in['sidebar'] === '' ? null : $in['sidebar'];
        $data['navbar']  = $in['navbar']  === '' ? null : $in['navbar'];

        try {
            $this->model->begin();
            if ($old) {
                $this->model->update($id, $data, $this->me);
                $mid = $id;
            } else {
                $mid = $this->model->insert($data, $this->me);
            }
            $this->model->setAccess($mid, $access, $this->me);
            $this->model->commit();
        } catch (Throwable $e) {
            $this->model->rollback();
            if ($e instanceof mysqli_sql_exception && (int)$e->getCode() === 1062) {
                $this->json(409, false, 'Nama modul sudah dipakai di plant tersebut.');
            }
            throw $e;
        }

        unset($_SESSION['_modules']);                           // sidebar admin langsung ter-update
        $this->log($old ? 'UPDATE' : 'CREATE', $in['plant_id'] . '/' . $in['nama_modul']);
        auth_flash('mod_msg', 'Modul ' . $in['nama_modul'] . ($old ? ' berhasil diperbarui.' : ' berhasil dibuat.'));
        $this->json(200, true, 'Modul tersimpan.');
    }

    /* ---------- 2. AKTIF / NONAKTIF ---------- */
    private function toggleStatus()
    {
        $m = $this->targetFromPost();
        if (in_array($m['nama_modul'], self::PROTECTED, true)) {
            $this->json(422, false, 'Modul sistem tidak bisa dinonaktifkan.');
        }
        $new = ($m['status'] === 'active') ? 'inactive' : 'active';
        $this->model->setStatus((int)$m['id'], $new, $this->me);
        unset($_SESSION['_modules']);
        $this->log($new === 'active' ? 'ENABLE' : 'DISABLE', $m['plant_id'] . '/' . $m['nama_modul']);
        auth_flash('mod_msg', 'Modul ' . $m['nama_modul'] . ($new === 'active' ? ' diaktifkan.' : ' dinonaktifkan.'));
        $this->json(200, true, 'Status diperbarui.');
    }

    /* ---------- 3. HAPUS ---------- */
    private function delete()
    {
        $m = $this->targetFromPost();
        if (in_array($m['nama_modul'], self::PROTECTED, true)) {
            $this->json(422, false, 'Modul sistem tidak bisa dihapus.');
        }
        $this->model->delete((int)$m['id']);                     // tm_modul_role ikut terhapus (FK cascade)
        unset($_SESSION['_modules']);
        $this->log('DELETE', $m['plant_id'] . '/' . $m['nama_modul']);
        auth_flash('mod_msg', 'Modul ' . $m['nama_modul'] . ' berhasil dihapus.');
        $this->json(200, true, 'Modul dihapus.');
    }

    /* =================================================================
     | HELPER
     ================================================================= */
    private function need(int $level)
    {
        if ($this->acc < $level) $this->json(403, false, 'Akses Anda tidak cukup untuk aksi ini.');
    }

    private function deniedView(int $level): bool
    {
        if ($this->acc >= $level) return false;
        echo '<div class="alert alert-danger m-3">Akses Anda tidak cukup untuk halaman ini.</div>';
        return true;
    }

    private function idFromPost(bool $required = true): int
    {
        $v  = (string)($_POST['id'] ?? '');
        $id = ctype_digit($v) ? (int)$v : 0;
        if ($required && !$id) $this->json(404, false, 'Modul tidak ditemukan.');
        return $id;
    }

    private function targetFromPost(): array
    {
        $m = $this->model->findById($this->idFromPost());
        if (!$m) $this->json(404, false, 'Modul tidak ditemukan.');
        return $m;
    }

    // akses[role_id] = 0..3 → [role_id => level] (0 / invalid dibuang, role harus aktif)
    private function parseAccess($raw): array
    {
        if (!is_array($raw)) return [];
        $tmp = [];
        foreach ($raw as $rid => $lv) {
            if (!is_scalar($lv) || !ctype_digit((string)$rid)) continue;
            $rid = (int)$rid;
            $lv  = (int)$lv;
            if ($rid > 0 && $lv >= ACC_READ && $lv <= ACC_FULL) $tmp[$rid] = $lv;
        }
        if (!$tmp) return [];
        $valid = array_flip($this->model->filterValidRoleIds(array_keys($tmp)));
        return array_intersect_key($tmp, $valid);
    }

    private function validate(array $in, array $access, int $id): ?string
    {
        if (!preg_match('/^[A-Z0-9]{2,10}$/', $in['plant_id']))         return 'Plant 2–10 karakter huruf/angka.';
        if (!preg_match('/^[a-z0-9 _-]{2,50}$/', $in['group']))          return 'Group 2–50 karakter: huruf kecil, angka, spasi, _ atau -.';
        if (!preg_match('/^[a-z0-9_]{2,50}$/', $in['nama_modul']))       return 'Nama modul 2–50 karakter: huruf kecil, angka, underscore.';
        if ($in['nama_modul'] === 'login')                               return 'Nama modul "login" tidak diizinkan.';
        if ($in['title'] === '' || mb_strlen($in['title']) > 100
            || preg_match('/[\x00-\x1F\x7F<>]/u', $in['title']))         return 'Title wajib diisi, maksimal 100 karakter, tanpa < >.';
        if (!isset(self::ICONS[$in['icon']]))                            return 'Icon tidak valid.';
        if (!in_array($in['directory'], $this->listDirs(), true))        return 'Directory tidak valid / folder tidak ditemukan.';
        if ($in['sidebar'] !== '' && !in_array($in['sidebar'], $this->listLayout('sidebar'), true)) return 'File sidebar tidak valid.';
        if ($in['navbar']  !== '' && !in_array($in['navbar'],  $this->listLayout('navbar'),  true)) return 'File navbar tidak valid.';
        if ($in['urutan'] < 1 || $in['urutan'] > 9999)                   return 'Urutan 1–9999.';
        if (!$access)                                                    return 'Atur minimal 1 role yang bisa mengakses.';
        if ($this->model->isTaken($in['plant_id'], $in['nama_modul'], $id)) return 'Nama modul sudah dipakai di plant tersebut.';
        return null;
    }

    // Folder modul di pages/ yang punya index.php (kecuali _login)
    private function listDirs(): array
    {
        $out = [];
        foreach (scandir(APP_PAGES_DIR) ?: [] as $d) {
            if ($d === '.' || $d === '..' || $d === '_login') continue;
            if (preg_match('/^[A-Za-z0-9_-]+$/', $d)
                && is_file(APP_PAGES_DIR . DIRECTORY_SEPARATOR . $d . DIRECTORY_SEPARATOR . 'index.php')) {
                $out[] = $d;
            }
        }
        natcasesort($out);
        return array_values($out);
    }

    // File layout di menu/ : sidebar*.php / navbar*.php
    private function listLayout(string $prefix): array
    {
        $out = [];
        foreach (scandir(APP_LAYOUT_DIR) ?: [] as $f) {
            if (preg_match('/^' . $prefix . '[A-Za-z0-9_-]*\.php$/', $f) && is_file(APP_LAYOUT_DIR . DIRECTORY_SEPARATOR . $f)) {
                $out[] = $f;
            }
        }
        sort($out);
        return $out;
    }

    private function json(int $code, bool $ok, string $msg, array $extra = [])
    {
        http_response_code($code);
        echo json_encode(['success' => $ok, 'message' => $msg] + $extra);
        exit;
    }

    private function log(string $event, string $target)
    {
        $target = preg_replace('/[^A-Za-z0-9\/._\-]/', '?', mb_substr($target, 0, 80));
        error_log(sprintf('[MODUL] %s target=%s by=%d ip=%s', $event, $target, $this->me, $_SERVER['REMOTE_ADDR'] ?? '-'));
    }
}