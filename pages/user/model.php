<?php
/**
 * MODULE : User
 * FILE   : model.php
 * TABLE  : tm_users, tm_user_role, tm_role
 *
 * ✅ ATURAN KERAS:
 * - SEMUA query SQL ada di sini, semua input pakai prepared statement
 * - Tidak ada echo / HTML
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;

class UserModel
{
    private $db;

    public function __construct(mysqli $mysqli)
    {
        $this->db = $mysqli;
    }

    public function begin()    { $this->db->begin_transaction(); }
    public function commit()   { $this->db->commit(); }
    public function rollback() { $this->db->rollback(); }

    /* ------------------------------------------------------------------
     | 1. LIST USER (+ roles)
     ------------------------------------------------------------------ */
    public function getAll(): array
    {
        $sql = "SELECT u.public_id, u.username, u.nik, u.nama, u.email, u.status, u.last_login_at,
                       u.must_change_password,
                       (u.locked_until IS NOT NULL AND u.locked_until > NOW()) AS is_locked,
                       GROUP_CONCAT(r.kode ORDER BY r.kode SEPARATOR '|') AS roles
                FROM tm_users u
                LEFT JOIN tm_user_role ur ON ur.user_id = u.id
                LEFT JOIN tm_role r       ON r.id = ur.role_id
                WHERE u.deleted_at IS NULL
                GROUP BY u.id
                ORDER BY u.nama";
        $res  = $this->db->query($sql);
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        if ($res) $res->free();
        return $rows;
    }

    /* ------------------------------------------------------------------
     | 2. CARI USER BY public_id
     ------------------------------------------------------------------ */
    public function findByPublicId(string $pid): ?array
    {
        $stmt = $this->db->prepare("SELECT id, public_id, username, nik, nama, email, mobile_no, user_type, status
                                    FROM tm_users
                                    WHERE public_id = ? AND deleted_at IS NULL
                                    LIMIT 1");
        $stmt->bind_param('s', $pid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /* ------------------------------------------------------------------
     | 3. ROLE
     ------------------------------------------------------------------ */
    public function getActiveRoles(): array
    {
        $res  = $this->db->query("SELECT id, kode, nama FROM tm_role WHERE status = 'active' ORDER BY kode");
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        if ($res) $res->free();
        return $rows;
    }

    public function getRoleIds(int $userId): array
    {
        $stmt = $this->db->prepare("SELECT role_id FROM tm_user_role WHERE user_id = ?");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $ids = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'role_id'));
        $stmt->close();
        return $ids;
    }

    public function getRoleIdByKode(string $kode): int
    {
        $stmt = $this->db->prepare("SELECT id FROM tm_role WHERE kode = ? AND status = 'active' LIMIT 1");
        $stmt->bind_param('s', $kode);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (int)($row['id'] ?? 0);
    }

    // Buang id yang bukan angka / tidak ada / role nonaktif
    public function filterValidRoleIds(array $ids): array
    {
        $ids = array_filter($ids, 'is_scalar');
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), function ($v) { return $v > 0; })));
        if (!$ids) return [];

        $in   = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT id FROM tm_role WHERE status = 'active' AND id IN ($in)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        $valid = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id'));
        $stmt->close();
        return $valid;
    }

    // User aktif punya role tertentu? (dipakai cek ADMINISTRATOR)
    public function hasRole(int $userId, string $kode): bool
    {
        $sql = "SELECT 1
                FROM tm_user_role ur
                JOIN tm_role r  ON r.id = ur.role_id AND r.status = 'active'
                JOIN tm_users u ON u.id = ur.user_id AND u.status = 'active' AND u.deleted_at IS NULL
                WHERE ur.user_id = ? AND r.kode = ?
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('is', $userId, $kode);
        $stmt->execute();
        $ok = (bool)$stmt->get_result()->fetch_row();
        $stmt->close();
        return $ok;
    }

    // Jumlah user aktif LAIN yang punya role tertentu
    public function countOtherActiveRole(int $excludeId, string $kode): int
    {
        $sql = "SELECT COUNT(DISTINCT u.id)
                FROM tm_users u
                JOIN tm_user_role ur ON ur.user_id = u.id
                JOIN tm_role r       ON r.id = ur.role_id AND r.kode = ? AND r.status = 'active'
                WHERE u.status = 'active' AND u.deleted_at IS NULL AND u.id <> ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('si', $kode, $excludeId);
        $stmt->execute();
        $n = (int)$stmt->get_result()->fetch_row()[0];
        $stmt->close();
        return $n;
    }

    /* ------------------------------------------------------------------
     | 4. CEK DUPLIKAT (termasuk user soft delete, karena unique index tetap berlaku)
     ------------------------------------------------------------------ */
    public function isTaken(string $field, string $value, int $excludeId = 0): bool
    {
        if (!in_array($field, ['username', 'nik', 'email'], true)) {
            throw new InvalidArgumentException('Field tidak diizinkan');
        }
        $stmt = $this->db->prepare("SELECT 1 FROM tm_users WHERE `$field` = ? AND id <> ? LIMIT 1");
        $stmt->bind_param('si', $value, $excludeId);
        $stmt->execute();
        $taken = (bool)$stmt->get_result()->fetch_row();
        $stmt->close();
        return $taken;
    }

    /* ------------------------------------------------------------------
     | 5. INSERT / UPDATE
     ------------------------------------------------------------------ */
    public function insert(array $d, string $hash, int $by): int
    {
        $sql = "INSERT INTO tm_users
                    (public_id, username, nik, nama, email, mobile_no, password, user_type,
                     status, must_change_password, password_changed_at, created_by)
                VALUES (UUID(), ?, ?, ?, ?, ?, ?, ?, 'active', 1, NOW(), ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('sssssssi', $d['username'], $d['nik'], $d['nama'], $d['email'],
                          $d['mobile_no'], $hash, $d['user_type'], $by);
        $stmt->execute();
        $id = (int)$stmt->insert_id;
        $stmt->close();
        return $id;
    }

    public function update(int $id, array $d, int $by): void
    {
        $sql = "UPDATE tm_users
                SET nik = ?, nama = ?, email = ?, mobile_no = ?, user_type = ?, updated_by = ?
                WHERE id = ? AND deleted_at IS NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('sssssii', $d['nik'], $d['nama'], $d['email'], $d['mobile_no'], $d['user_type'], $by, $id);
        $stmt->execute();
        $stmt->close();
    }

    public function setRoles(int $userId, array $roleIds, int $by): void
    {
        $del = $this->db->prepare("DELETE FROM tm_user_role WHERE user_id = ?");
        $del->bind_param('i', $userId);
        $del->execute();
        $del->close();

        $ins = $this->db->prepare("INSERT INTO tm_user_role (user_id, role_id, created_by) VALUES (?, ?, ?)");
        foreach ($roleIds as $rid) {
            $rid = (int)$rid;
            $ins->bind_param('iii', $userId, $rid, $by);
            $ins->execute();
        }
        $ins->close();
    }

    /* ------------------------------------------------------------------
     | 6. RESET PASSWORD / STATUS / HAPUS
     |    password_changed_at = NOW() → semua sesi user tsb otomatis logout (guard)
     ------------------------------------------------------------------ */
    public function resetPassword(int $id, string $hash, int $by): void
    {
        $sql = "UPDATE tm_users
                SET password = ?, must_change_password = 1, password_changed_at = NOW(),
                    failed_login_count = 0, locked_until = NULL, updated_by = ?
                WHERE id = ? AND deleted_at IS NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('sii', $hash, $by, $id);
        $stmt->execute();
        $stmt->close();
    }

    public function setStatus(int $id, string $status, int $by): void
    {
        $stmt = $this->db->prepare("UPDATE tm_users SET status = ?, updated_by = ? WHERE id = ? AND deleted_at IS NULL");
        $stmt->bind_param('sii', $status, $by, $id);
        $stmt->execute();
        $stmt->close();
    }

    public function softDelete(int $id, int $by): void
    {
        $stmt = $this->db->prepare("UPDATE tm_users
                                    SET deleted_at = NOW(), status = 'inactive', updated_by = ?
                                    WHERE id = ? AND deleted_at IS NULL");
        $stmt->bind_param('ii', $by, $id);
        $stmt->execute();
        $stmt->close();
    }
// END
}