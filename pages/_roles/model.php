<?php
/**
 * MODULE : Role
 * FILE   : model.php
 * TABLE  : tm_role (+ baca tm_user_role, tm_users, tm_modul_role, tm_modul)
 * ✅ SEMUA query di sini, prepared statement, tanpa echo/HTML
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;

class RoleModel
{
    private $db;

    public function __construct(mysqli $mysqli)
    {
        $this->db = $mysqli;
    }

    /* ------------------------------------------------------------------
     | 1. LIST ROLE + jumlah user aktif & modul
     ------------------------------------------------------------------ */
    public function getAll(): array
    {
        $sql = "SELECT r.id, r.kode, r.nama, r.status, r.created,
                       (SELECT COUNT(*) FROM tm_user_role ur
                          JOIN tm_users u ON u.id = ur.user_id AND u.deleted_at IS NULL
                         WHERE ur.role_id = r.id)                                   AS n_user,
                        (SELECT COUNT(*) FROM tm_modul_role mr
                          JOIN tm_modul m ON m.id = mr.modul_id
                         WHERE mr.role_id = r.id AND m.nama_modul <> ?)            AS n_modul
                FROM tm_role r
                ORDER BY r.kode";
        $stmt = $this->db->prepare($sql);
        $skip = APP_DEFAULT_MODUL;                       // modul home tidak dihitung
        $stmt->bind_param('s', $skip);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT id, kode, nama, status FROM tm_role WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function isKodeTaken(string $kode): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM tm_role WHERE kode = ? LIMIT 1");
        $stmt->bind_param('s', $kode);
        $stmt->execute();
        $taken = (bool)$stmt->get_result()->fetch_row();
        $stmt->close();
        return $taken;
    }

    /* ------------------------------------------------------------------
     | 2. DETAIL: user pemilik role & modul yang bisa diakses
     ------------------------------------------------------------------ */
    public function getUsers(int $roleId): array
    {
        $sql = "SELECT u.username, u.nama, u.status
                FROM tm_user_role ur
                JOIN tm_users u ON u.id = ur.user_id AND u.deleted_at IS NULL
                WHERE ur.role_id = ?
                ORDER BY u.nama";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $roleId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getModuls(int $roleId): array
    {
        $sql = "SELECT m.plant_id, m.`group`, m.nama_modul, m.title, m.icon, m.status, mr.akses
                FROM tm_modul_role mr
                JOIN tm_modul m ON m.id = mr.modul_id
                WHERE mr.role_id = ?
                ORDER BY m.plant_id, m.`group`, m.urutan";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $roleId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function countUsers(int $roleId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM tm_user_role WHERE role_id = ?");
        $stmt->bind_param('i', $roleId);
        $stmt->execute();
        $n = (int)$stmt->get_result()->fetch_row()[0];
        $stmt->close();
        return $n;
    }

    public function countModuls(int $roleId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*)
                            FROM tm_modul_role mr
                            JOIN tm_modul m ON m.id = mr.modul_id
                            WHERE mr.role_id = ? AND m.nama_modul <> ?");
        $skip = APP_DEFAULT_MODUL;                       // modul home tidak dihitung
        $stmt->bind_param('is', $roleId, $skip);

        $stmt->execute();
        $n = (int)$stmt->get_result()->fetch_row()[0];
        $stmt->close();
        return $n;
    }

    /* ------------------------------------------------------------------
     | 3. INSERT / UPDATE / STATUS / HAPUS
     ------------------------------------------------------------------ */
    public function insert(string $kode, string $nama, string $status, int $by): int
    {
        $stmt = $this->db->prepare("INSERT INTO tm_role (kode, nama, status, created_by) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('sssi', $kode, $nama, $status, $by);
        $stmt->execute();
        $id = (int)$stmt->insert_id;
        $stmt->close();
        return $id;
    }

    public function update(int $id, string $nama, string $status, int $by): void
    {
        $stmt = $this->db->prepare("UPDATE tm_role SET nama = ?, status = ?, updated_by = ? WHERE id = ?");
        $stmt->bind_param('ssii', $nama, $status, $by, $id);
        $stmt->execute();
        $stmt->close();
    }

    public function setStatus(int $id, string $status, int $by): void
    {
        $stmt = $this->db->prepare("UPDATE tm_role SET status = ?, updated_by = ? WHERE id = ?");
        $stmt->bind_param('sii', $status, $by, $id);
        $stmt->execute();
        $stmt->close();
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare("DELETE FROM tm_role WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    }
// END
}