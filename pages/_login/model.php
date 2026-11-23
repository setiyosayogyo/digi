<?php
/**
 * MODULE : Login / Auth
 * FILE   : model.php
 * TABLE  : tm_users
 *
 * ✅ ATURAN KERAS:
 * - SEMUA query SQL ada di sini
 * - Tidak ada echo / HTML di model
 * - Semua input pakai prepared statement (anti SQL injection)
 * - Perbandingan waktu pakai NOW() di DB (anti selisih timezone)
 *
 * METHOD:
 *   getDbNow()               -> jam server DB
 *   findUserForLogin($login) -> cari user by username / NIK / email
 *   registerFailedLogin()    -> tambah counter gagal, kunci jika lewat batas
 *   registerSuccessLogin()   -> reset counter, catat last_login_at, upgrade hash
 *   getAuthState()           -> status akun untuk guard()
 *   getPasswordHash($id)     -> hash password saat ini
 *   updatePassword()         -> simpan password baru
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;

class AuthModel
{
    private $db;

    public function __construct(mysqli $mysqli)
    {
        $this->db = $mysqli;
    }

    /* ------------------------------------------------------------------
     | 1. JAM SERVER DB
     ------------------------------------------------------------------ */
    public function getDbNow()
    {
        $result = $this->db->query("SELECT NOW() AS n");
        $row    = $result ? $result->fetch_assoc() : null;
        if ($result) $result->free();
        return $row['n'] ?? date('Y-m-d H:i:s');
    }

    /* ------------------------------------------------------------------
     | 2. CARI USER UNTUK LOGIN (username / NIK / email)
     |    Prioritas: username → NIK → email
     ------------------------------------------------------------------ */
    public function findUserForLogin($login)
    {
        $sql = "SELECT id, public_id, username, nama, password, user_type, status, email,
                       must_change_password,
                       (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked,
                       GREATEST(1, CEIL(TIMESTAMPDIFF(SECOND, NOW(), locked_until) / 60)) AS lock_min
                FROM tm_users
                WHERE (username = ? OR nik = ? OR email = ?)
                  AND deleted_at IS NULL
                ORDER BY (username = ?) DESC, (nik = ?) DESC
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return null;
        $stmt->bind_param('sssss', $login, $login, $login, $login, $login);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $data ?: null;
    }

    /* ------------------------------------------------------------------
     | 3. LOGIN GAGAL
     |    Urutan SET penting: locked_until dihitung dari count LAMA dulu
     ------------------------------------------------------------------ */
    public function registerFailedLogin($id, $maxFail, $lockMinutes)
    {
        $sql = "UPDATE tm_users SET
                    locked_until       = IF(failed_login_count + 1 >= ?, NOW() + INTERVAL ? MINUTE, locked_until),
                    failed_login_count = IF(failed_login_count + 1 >= ?, 0, failed_login_count + 1)
                WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param('iiii', $maxFail, $lockMinutes, $maxFail, $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /* ------------------------------------------------------------------
     | 4. LOGIN SUKSES (+ upgrade hash jika algoritma lama)
     ------------------------------------------------------------------ */
    public function registerSuccessLogin($id, $now, $newHash = null)
    {
        if ($newHash !== null) {
            $sql  = "UPDATE tm_users
                     SET failed_login_count = 0, locked_until = NULL, last_login_at = ?, password = ?
                     WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) return false;
            $stmt->bind_param('ssi', $now, $newHash, $id);
        } else {
            $sql  = "UPDATE tm_users
                     SET failed_login_count = 0, locked_until = NULL, last_login_at = ?
                     WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) return false;
            $stmt->bind_param('si', $now, $id);
        }
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /* ------------------------------------------------------------------
     | 5. STATUS AKUN UNTUK GUARD
     |    pwd_changed = 1 jika password diganti SETELAH sesi ini login
     ------------------------------------------------------------------ */
    public function getAuthState($id, $loginAt)
    {
        $sql = "SELECT status, must_change_password,
                       (password_changed_at IS NOT NULL AND password_changed_at > ?) AS pwd_changed
                FROM tm_users
                WHERE id = ? AND deleted_at IS NULL
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return null;
        $stmt->bind_param('si', $loginAt, $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $data ?: null;
    }

    /* ------------------------------------------------------------------
     | 6. HASH PASSWORD SAAT INI
     ------------------------------------------------------------------ */
    public function getPasswordHash($id)
    {
        $sql  = "SELECT password FROM tm_users WHERE id = ? AND deleted_at IS NULL LIMIT 1";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return null;
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row['password'] ?? null;
    }

    /* ------------------------------------------------------------------
     | 7. SIMPAN PASSWORD BARU
     ------------------------------------------------------------------ */
    public function updatePassword($id, $hash)
    {
        $sql = "UPDATE tm_users SET
                    password             = ?,
                    password_changed_at  = NOW(),
                    must_change_password = 0,
                    failed_login_count   = 0,
                    locked_until         = NULL,
                    updated_by           = ?
                WHERE id = ? AND deleted_at IS NULL";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param('sii', $hash, $id, $id);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        return ($affected > 0);
    }

    /* ------------------------------------------------------------------
     | 8. DAFTAR ROLE AKTIF USER
     ------------------------------------------------------------------ */
    public function getUserRoles($id)
    {
        $sql  = "SELECT r.kode
                 FROM tm_user_role ur
                 JOIN tm_role r ON r.id = ur.role_id AND r.status = 'active'
                 WHERE ur.user_id = ?";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res   = $stmt->get_result();
        $roles = [];
        while ($row = $res->fetch_assoc()) {
            $roles[] = $row['kode'];
        }
        $stmt->close();
        return $roles;
    }
// END
}