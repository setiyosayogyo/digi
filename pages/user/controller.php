<?php
/**
 * MODULE : User
 * FILE   : controller.php
 * TABLE  : tm_users, tm_user_role, tm_role
 *
 * ✅ ATURAN KERAS:
 * - NO query SQL di controller (semua lewat model)
 * - Setiap aksi dicek ulang: user login WAJIB punya role ADMINISTRATOR (dari DB, bukan session)
 * - Identitas user di browser = public_id (UUID), bukan id angka (anti IDOR)
 * - Admin tidak bisa mengunci dirinya sendiri / menghilangkan administrator terakhir
 *
 * METHOD TAMPILAN : index() | add() | edit($pid)
 * METHOD AKSI     : handle($do) → save | resetPassword | toggleStatus | delete
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;

require_once __DIR__ . '/model.php';

class UserController
{
    const ADMIN_ROLE = 'ADMINISTRATOR';
    const USER_TYPES = ['employee' => 'Employee', 'vendor' => 'Vendor', 'admin' => 'Admin'];
    const PID_RE     = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    private $model;
    private $me;
    private $allowed;

    public function __construct($mysqli)
    {
        $this->model   = new UserModel($mysqli);
        $this->me      = (int)auth_user('user_id');
        $this->allowed = $this->model->hasRole($this->me, self::ADMIN_ROLE);
    }

    /* =================================================================
     | TAMPILAN
     ================================================================= */
    public function index()
    {
        if ($this->deniedView()) return;
        $users = $this->model->getAll();
        $myPid = (string)auth_user('public_id');
        $msg   = auth_flash('user_msg');
        require __DIR__ . '/view_index.php';
    }

    public function add()
    {
        if ($this->deniedView()) return;
        $mode        = 'add';
        $user        = ['public_id' => '', 'username' => '', 'nik' => '', 'nama' => '', 'email' => '',
                        'mobile_no' => '', 'user_type' => 'employee', 'status' => 'active'];
        $userRoleIds = [];
        $roles       = $this->model->getActiveRoles();
        $userTypes   = self::USER_TYPES;
        $isSelf      = false;
        require __DIR__ . '/view_form.php';
    }

    public function edit($pid)
    {
        if ($this->deniedView()) return;
        $user = preg_match(self::PID_RE, (string)$pid) ? $this->model->findByPublicId((string)$pid) : null;
        if (!$user) {
            echo '<div class="alert alert-warning m-3">User tidak ditemukan.</div>';
            return;
        }
        $mode        = 'edit';
        $userRoleIds = $this->model->getRoleIds((int)$user['id']);
        $roles       = $this->model->getActiveRoles();
        $userTypes   = self::USER_TYPES;
        $isSelf      = ((int)$user['id'] === $this->me);
        unset($user['id']);                              // id angka tidak dikirim ke view
        require __DIR__ . '/view_form.php';
    }

    /* =================================================================
     | AKSI (AJAX → JSON)
     ================================================================= */
    public function handle(string $do)
    {
        if (!$this->allowed) $this->json(403, false, 'Akses ditolak.');

        switch ($do) {
            case 'save':           $this->save();          break;
            case 'reset_password': $this->resetPassword(); break;
            case 'toggle_status':  $this->toggleStatus();  break;
            case 'delete':         $this->delete();        break;
        }
        $this->json(400, false, 'Aksi tidak dikenal.');
    }

    /* ---------- 1. SIMPAN (tambah / edit + roles) ---------- */
    private function save()
    {
        $mode = (($_POST['mode'] ?? '') === 'edit') ? 'edit' : 'add';
        $in = [
            'username'  => trim((string)($_POST['username'] ?? '')),
            'nik'       => trim((string)($_POST['nik'] ?? '')),
            'nama'      => trim(preg_replace('/\s+/u', ' ', (string)($_POST['nama'] ?? ''))),
            'email'     => strtolower(trim((string)($_POST['email'] ?? ''))),
            'mobile_no' => preg_replace('/[\s\-]/', '', (string)($_POST['mobile_no'] ?? '')),
            'user_type' => (string)($_POST['user_type'] ?? 'employee'),
        ];
        $roleIds = $this->model->filterValidRoleIds((array)($_POST['roles'] ?? []));

        $target = null;
        if ($mode === 'edit') {
            $target = $this->targetFromPost();
            $in['username'] = $target['username'];      // username tidak bisa diubah
        }
        $tid = $target ? (int)$target['id'] : 0;

        if ($err = $this->validate($in, $roleIds, $tid)) $this->json(422, false, $err);

        // -- proteksi role ADMINISTRATOR
        if ($target) {
            $adminId   = $this->model->getRoleIdByKode(self::ADMIN_ROLE);
            $wasAdmin  = $this->model->hasRole($tid, self::ADMIN_ROLE);
            $willAdmin = $adminId && in_array($adminId, $roleIds, true);
            if ($wasAdmin && !$willAdmin) {
                if ($tid === $this->me) {
                    $this->json(422, false, 'Anda tidak bisa mencabut role ADMINISTRATOR dari akun sendiri.');
                }
                if ($this->model->countOtherActiveRole($tid, self::ADMIN_ROLE) === 0) {
                    $this->json(422, false, 'Minimal harus ada 1 administrator aktif.');
                }
            }
        }

        $data = [
            'username'  => $in['username'],
            'nik'       => $in['nik']       === '' ? null : $in['nik'],
            'nama'      => $in['nama'],
            'email'     => $in['email']     === '' ? null : $in['email'],
            'mobile_no' => $in['mobile_no'] === '' ? null : $in['mobile_no'],
            'user_type' => $in['user_type'],
        ];

        $temp = null;
        try {
            $this->model->begin();
            if ($target) {
                $this->model->update($tid, $data, $this->me);
                $uid = $tid;
            } else {
                $temp = $this->genPassword();
                $uid  = $this->model->insert($data, password_hash($temp, PASSWORD_DEFAULT), $this->me);
            }
            $this->model->setRoles($uid, $roleIds, $this->me);
            $this->model->commit();
        } catch (Throwable $e) {
            $this->model->rollback();
            if ($e instanceof mysqli_sql_exception && (int)$e->getCode() === 1062) {
                $this->json(409, false, 'Username / NIK / Email sudah dipakai user lain.');
            }
            throw $e;                                    // dicatat app_handle_action + kode referensi
        }

        $this->log($target ? 'UPDATE' : 'CREATE', $in['username']);

        if ($temp !== null) {
            auth_flash('user_msg', 'User ' . $in['username'] . ' berhasil dibuat.');
            $this->json(200, true, 'User berhasil dibuat.', ['username' => $in['username'], 'temp_password' => $temp]);
        }
        auth_flash('user_msg', 'User ' . $in['username'] . ' berhasil diperbarui.');
        $this->json(200, true, 'User berhasil diperbarui.');
    }

    /* ---------- 2. RESET PASSWORD ---------- */
    private function resetPassword()
    {
        $t = $this->targetFromPost();
        if ((int)$t['id'] === $this->me) {
            $this->json(422, false, 'Untuk akun sendiri gunakan menu Ganti Password.');
        }
        $temp = $this->genPassword();
        $this->model->resetPassword((int)$t['id'], password_hash($temp, PASSWORD_DEFAULT), $this->me);
        $this->log('RESET_PASSWORD', $t['username']);
        auth_flash('user_msg', 'Password ' . $t['username'] . ' berhasil direset.');
        $this->json(200, true, 'Password berhasil direset.', ['username' => $t['username'], 'temp_password' => $temp]);
    }

    /* ---------- 3. AKTIF / NONAKTIF ---------- */
    private function toggleStatus()
    {
        $t   = $this->targetFromPost();
        $tid = (int)$t['id'];
        $new = ($t['status'] === 'active') ? 'inactive' : 'active';

        if ($new === 'inactive') $this->guardNotLastAdmin($tid, 'menonaktifkan');

        $this->model->setStatus($tid, $new, $this->me);
        $this->log($new === 'active' ? 'ENABLE' : 'DISABLE', $t['username']);
        auth_flash('user_msg', 'User ' . $t['username'] . ($new === 'active' ? ' diaktifkan.' : ' dinonaktifkan.'));
        $this->json(200, true, 'Status user diperbarui.');
    }

    /* ---------- 4. HAPUS (soft delete) ---------- */
    private function delete()
    {
        $t   = $this->targetFromPost();
        $tid = (int)$t['id'];
        $this->guardNotLastAdmin($tid, 'menghapus');

        $this->model->softDelete($tid, $this->me);
        $this->log('DELETE', $t['username']);
        auth_flash('user_msg', 'User ' . $t['username'] . ' berhasil dihapus.');
        $this->json(200, true, 'User berhasil dihapus.');
    }

    /* =================================================================
     | HELPER
     ================================================================= */
    private function deniedView(): bool
    {
        if ($this->allowed) return false;
        echo '<div class="alert alert-danger m-3">Akses ditolak. Modul ini khusus administrator.</div>';
        return true;
    }

    private function targetFromPost(): array
    {
        $pid = (string)($_POST['id'] ?? '');
        $t   = preg_match(self::PID_RE, $pid) ? $this->model->findByPublicId($pid) : null;
        if (!$t) $this->json(404, false, 'User tidak ditemukan.');
        return $t;
    }

    private function guardNotLastAdmin(int $tid, string $verb)
    {
        if ($tid === $this->me) {
            $this->json(422, false, "Anda tidak bisa {$verb} akun sendiri.");
        }
        if ($this->model->hasRole($tid, self::ADMIN_ROLE)
            && $this->model->countOtherActiveRole($tid, self::ADMIN_ROLE) === 0) {
            $this->json(422, false, 'Minimal harus ada 1 administrator aktif.');
        }
    }

    private function validate(array $in, array $roleIds, int $tid): ?string
    {
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $in['username'])) {
            return 'Username 3–50 karakter: huruf, angka, titik, minus, underscore.';
        }
        if ($in['nama'] === '' || mb_strlen($in['nama']) > 150 || preg_match('/[\x00-\x1F\x7F<>]/u', $in['nama'])) {
            return 'Nama wajib diisi, maksimal 150 karakter, tanpa karakter < >.';
        }
        if ($in['nik'] !== '' && !preg_match('/^[A-Za-z0-9.\-]{1,30}$/', $in['nik'])) {
            return 'NIK maksimal 30 karakter (huruf, angka, titik, minus).';
        }
        if ($in['email'] !== '' && (strlen($in['email']) > 255 || !filter_var($in['email'], FILTER_VALIDATE_EMAIL))) {
            return 'Format email tidak valid.';
        }
        if ($in['mobile_no'] !== '' && !preg_match('/^\+?[0-9]{8,15}$/', $in['mobile_no'])) {
            return 'No. HP harus 8–15 digit.';
        }
        if (!isset(self::USER_TYPES[$in['user_type']])) {
            return 'Tipe user tidak valid.';
        }
        if (!$roleIds) {
            return 'Pilih minimal 1 role.';
        }
        foreach (['username' => 'Username', 'nik' => 'NIK'] as $f => $label) {
            if ($in[$f] !== '' && $this->model->isTaken($f, $in[$f], $tid)) {
                return "{$label} sudah dipakai user lain.";
            }
        }
        return null;
    }

    // Password sementara: 10 karakter, pasti ada huruf & angka, tanpa karakter ambigu (0/O, 1/l/I)
    private function genPassword(int $len = 10): string
    {
        $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz';
        $digits  = '23456789';
        $all     = $letters . $digits;
        $chars   = [$letters[random_int(0, strlen($letters) - 1)], $digits[random_int(0, strlen($digits) - 1)]];
        for ($i = 2; $i < $len; $i++) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }
        for ($i = count($chars) - 1; $i > 0; $i--) {      // Fisher-Yates (CSPRNG)
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }
        return implode('', $chars);
    }

    private function json(int $code, bool $ok, string $msg, array $extra = [])
    {
        http_response_code($code);
        echo json_encode(['success' => $ok, 'message' => $msg] + $extra);
        exit;
    }

    private function log(string $event, string $target)
    {
        $target = preg_replace('/[^A-Za-z0-9@._\-]/', '?', mb_substr($target, 0, 60));
        error_log(sprintf('[USER] %s target=%s by=%d ip=%s', $event, $target, $this->me, $_SERVER['REMOTE_ADDR'] ?? '-'));
    }
}