<?php
/**
 * MODULE : Register Modul
 * FILE   : model.php
 * TABLE  : tm_modul, tm_modul_role, tm_role
 * ✅ SEMUA query di sini, prepared statement, tanpa echo/HTML
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;

class RegisterModulModel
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
     | 1. LIST MODUL + ringkasan akses (kode|level;;kode|level)
     ------------------------------------------------------------------ */
    public function getAll(): array
    {
        $sql = "SELECT m.id, m.plant_id, m.`group`, m.nama_modul, m.title, m.icon, m.directory,
                       m.sidebar, m.navbar, m.urutan, m.hidden, m.status,
                       GROUP_CONCAT(CONCAT(r.kode, '|', mr.akses) ORDER BY mr.akses DESC, r.kode SEPARATOR ';;') AS akses_list
                FROM tm_modul m
                LEFT JOIN tm_modul_role mr ON mr.modul_id = m.id
                LEFT JOIN tm_role r        ON r.id = mr.role_id
                GROUP BY m.id
                ORDER BY m.plant_id, m.`group`, m.urutan, m.id";
        $res  = $this->db->query($sql);
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        if ($res) $res->free();
        return $rows;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT id, plant_id, `group`, nama_modul, title, icon, directory,
                                           sidebar, navbar, urutan, hidden, status
                                    FROM tm_modul WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /* ------------------------------------------------------------------
     | 2. DATA PENDUKUNG FORM
     ------------------------------------------------------------------ */
    public function getGroups(): array
    {
        $res  = $this->db->query("SELECT DISTINCT `group` FROM tm_modul ORDER BY `group`");
        $rows = $res ? array_column($res->fetch_all(MYSQLI_ASSOC), 'group') : [];
        if ($res) $res->free();
        return $rows;
    }

    public function getPlants(): array
    {
        $res  = $this->db->query("SELECT DISTINCT plant_id FROM tm_modul ORDER BY plant_id");
        $rows = $res ? array_column($res->fetch_all(MYSQLI_ASSOC), 'plant_id') : [];
        if ($res) $res->free();
        return $rows;
    }

    public function getActiveRoles(): array
    {
        $res  = $this->db->query("SELECT id, kode FROM tm_role WHERE status = 'active' ORDER BY kode");
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        if ($res) $res->free();
        return $rows;
    }

    // [role_id => level]
    public function getAccess(int $modulId): array
    {
        $stmt = $this->db->prepare("SELECT role_id, akses FROM tm_modul_role WHERE modul_id = ?");
        $stmt->bind_param('i', $modulId);
        $stmt->execute();
        $out = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            $out[(int)$r['role_id']] = (int)$r['akses'];
        }
        $stmt->close();
        return $out;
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

    public function filterValidRoleIds(array $ids): array
    {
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

    public function isTaken(string $plant, string $nama, int $excludeId = 0): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM tm_modul WHERE plant_id = ? AND nama_modul = ? AND id <> ? LIMIT 1");
        $stmt->bind_param('ssi', $plant, $nama, $excludeId);
        $stmt->execute();
        $taken = (bool)$stmt->get_result()->fetch_row();
        $stmt->close();
        return $taken;
    }

    /* ------------------------------------------------------------------
     | 3. INSERT / UPDATE / AKSES
     ------------------------------------------------------------------ */
    public function insert(array $d, int $by): int
    {
        $sql = "INSERT INTO tm_modul
                    (plant_id, `group`, nama_modul, title, icon, directory, sidebar, navbar, urutan, hidden, status, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ssssssssiisi', $d['plant_id'], $d['group'], $d['nama_modul'], $d['title'], $d['icon'],
                          $d['directory'], $d['sidebar'], $d['navbar'], $d['urutan'], $d['hidden'], $d['status'], $by);
        $stmt->execute();
        $id = (int)$stmt->insert_id;
        $stmt->close();
        return $id;
    }

    public function update(int $id, array $d, int $by): void
    {
        $sql = "UPDATE tm_modul
                SET plant_id = ?, `group` = ?, title = ?, icon = ?, directory = ?, sidebar = ?, navbar = ?,
                    urutan = ?, hidden = ?, status = ?, updated_by = ?
                WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('sssssssiisii', $d['plant_id'], $d['group'], $d['title'], $d['icon'], $d['directory'],
                          $d['sidebar'], $d['navbar'], $d['urutan'], $d['hidden'], $d['status'], $by, $id);
        $stmt->execute();
        $stmt->close();
    }

    public function setAccess(int $modulId, array $access, int $by): void
    {
        $del = $this->db->prepare("DELETE FROM tm_modul_role WHERE modul_id = ?");
        $del->bind_param('i', $modulId);
        $del->execute();
        $del->close();

        $ins = $this->db->prepare("INSERT INTO tm_modul_role (modul_id, role_id, akses, created_by) VALUES (?, ?, ?, ?)");
        foreach ($access as $rid => $lv) {
            $rid = (int)$rid;
            $lv  = (int)$lv;
            $ins->bind_param('iiii', $modulId, $rid, $lv, $by);
            $ins->execute();
        }
        $ins->close();
    }

    public function setStatus(int $id, string $status, int $by): void
    {
        $stmt = $this->db->prepare("UPDATE tm_modul SET status = ?, updated_by = ? WHERE id = ?");
        $stmt->bind_param('sii', $status, $by, $id);
        $stmt->execute();
        $stmt->close();
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare("DELETE FROM tm_modul WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    }
// END
}