<?php
/**
 * MODULE : Role
 * FILE   : controller.php
 * TABLE  : tm_role (+ baca tm_user_role, tm_users, tm_modul_role, tm_modul)
 *
 * ✅ ATURAN KERAS:
 * - NO query SQL di controller
 * - Level akses: Read = lihat | Write = tambah/edit/aktif-nonaktif | Full = hapus
 * - kode role TIDAK bisa diubah setelah dibuat (dipakai di code, mis. 'ADMINISTRATOR')
 * - Role sistem (ADMINISTRATOR) tidak bisa dinonaktifkan / dihapus
 * - Hapus ditolak jika role masih dipakai user / modul
 *
 * METHOD TAMPILAN : index() | add() | edit($id)
 * METHOD AKSI     : handle($do) → save | toggleStatus | delete
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;

require_once __DIR__ . '/model.php';

class RoleController
{
    const SELF_MODUL = 'roles';
    const PROTECTED  = ['ADMINISTRATOR'];
    const ACC_LABEL  = [ACC_READ => 'Read', ACC_WRITE => 'Write', ACC_FULL => 'Full'];

    private $model;
    private $me;
    private $acc;

    public function __construct($mysqli)
    {
        $this->model = new RoleModel($mysqli);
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
        $msg       = auth_flash('role_msg');
        require __DIR__ . '/view_index.php';
    }

    public function add()
    {
        if ($this->deniedView(ACC_WRITE)) return;
        $mode      = 'add';
        $role      = ['id' => 0, 'kode' => '', 'nama' => '', 'status' => 'active'];
        $users     = [];
        $moduls    = [];
        $isProtect = false;
        $canWrite  = true;
        $accLabel  = self::ACC_LABEL;
        require __DIR__ . '/view_form.php';
    }

    // Edit (Write) / detail read-only (Read)
    public function edit($id)
    {
        if ($this->deniedView(ACC_READ)) return;
        $id   = ctype_digit((string)$id) ? (int)$id : 0;
        $role = $id ? $this->model->findById($id) : null;
        if (!$role) {
            echo '<div class="alert alert-warning m-3">Role tidak ditemukan.</div>';
            return;
        }
        $mode      = 'edit';
        $users     = $this->model->getUsers($id);
        $moduls    = $this->model->getModuls($id);
        $isProtect = in_array($role['kode'], self::PROTECTED, true);
        $canWrite  = $this->acc >= ACC_WRITE;
        $accLabel  = self::ACC_LABEL;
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
        if ($id && !$old) $this->json(404, false, 'Role tidak ditemukan.');

        $kode   = $old ? $old['kode'] : strtoupper(trim(preg_replace('/\s+/', ' ', (string)($_POST['kode'] ?? ''))));
        $nama   = trim(preg_replace('/\s+/u', ' ', (string)($_POST['nama'] ?? '')));
        $status = (($_POST['status'] ?? 'active') === 'inactive') ? 'inactive' : 'active';
        if (in_array($kode, self::PROTECTED, true)) $status = 'active';

        if (!preg_match('/^[A-Z0-9][A-Z0-9 _-]{1,49}$/', $kode)) {
            $this->json(422, false, 'Kode 2–50 karakter: huruf besar, angka, spasi, _ atau -.');
        }
        if ($nama === '' || mb_strlen($nama) > 100 || preg_match('/[\x00-\x1F\x7F<>]/u', $nama)) {
            $this->json(422, false, 'Nama wajib diisi, maksimal 100 karakter, tanpa < >.');
        }
        if (!$old && $this->model->isKodeTaken($kode)) {
            $this->json(409, false, 'Kode role sudah dipakai.');
        }

        try {
            if ($old) {
                $this->model->update($id, $nama, $status, $this->me);
            } else {
                $this->model->insert($kode, $nama, $status, $this->me);
            }
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() === 1062) $this->json(409, false, 'Kode role sudah dipakai.');
            throw $e;
        }

        unset($_SESSION['_modules']);                         // status role memengaruhi akses modul
        $this->log($old ? 'UPDATE' : 'CREATE', $kode);
        auth_flash('role_msg', 'Role ' . $kode . ($old ? ' berhasil diperbarui.' : ' berhasil dibuat.'));
        $this->json(200, true, 'Role tersimpan.');
    }

    /* ---------- 2. AKTIF / NONAKTIF ---------- */
    private function toggleStatus()
    {
        $r = $this->targetFromPost();
        if (in_array($r['kode'], self::PROTECTED, true)) {
            $this->json(422, false, 'Role sistem tidak bisa dinonaktifkan.');
        }
        $new = ($r['status'] === 'active') ? 'inactive' : 'active';
        $this->model->setStatus((int)$r['id'], $new, $this->me);
        unset($_SESSION['_modules']);
        $this->log($new === 'active' ? 'ENABLE' : 'DISABLE', $r['kode']);
        auth_flash('role_msg', 'Role ' . $r['kode'] . ($new === 'active' ? ' diaktifkan.' : ' dinonaktifkan.'));
        $this->json(200, true, 'Status diperbarui.');
    }

    /* ---------- 3. HAPUS ---------- */
    private function delete()
    {
        $r = $this->targetFromPost();
        if (in_array($r['kode'], self::PROTECTED, true)) {
            $this->json(422, false, 'Role sistem tidak bisa dihapus.');
        }
        $nUser  = $this->model->countUsers((int)$r['id']);
        $nModul = $this->model->countModuls((int)$r['id']);
        if ($nUser > 0 || $nModul > 0) {
            $this->json(422, false, "Role masih dipakai {$nUser} user dan {$nModul} modul. Nonaktifkan saja, atau lepas dulu dari user/modul.");
        }
        $this->model->delete((int)$r['id']);             // akses home (tm_modul_role) ikut terhapus via FK CASCADE
        unset($_SESSION['_modules']);
        $this->log('DELETE', $r['kode']);
        auth_flash('role_msg', 'Role ' . $r['kode'] . ' berhasil dihapus.');
        $this->json(200, true, 'Role dihapus.');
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
        if ($required && !$id) $this->json(404, false, 'Role tidak ditemukan.');
        return $id;
    }

    private function targetFromPost(): array
    {
        $r = $this->model->findById($this->idFromPost());
        if (!$r) $this->json(404, false, 'Role tidak ditemukan.');
        return $r;
    }

    private function json(int $code, bool $ok, string $msg, array $extra = [])
    {
        http_response_code($code);
        echo json_encode(['success' => $ok, 'message' => $msg] + $extra);
        exit;
    }

    private function log(string $event, string $target)
    {
        $target = preg_replace('/[^A-Za-z0-9 ._\-]/', '?', mb_substr($target, 0, 60));
        error_log(sprintf('[ROLE] %s target=%s by=%d ip=%s', $event, $target, $this->me, $_SERVER['REMOTE_ADDR'] ?? '-'));
    }
}