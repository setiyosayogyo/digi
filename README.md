<div align="center">

# 🏭 DIGI — Digital Plant Dashboard

**Platform web internal yang cepat, aman, dan siap pakai untuk digitalisasi operasional pabrik/kantor.**

Dibangun dengan PHP Native (MVC) · MySQL/MariaDB · Bootstrap 5 · **AdminLTE 4** · jQuery

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-10.x-003545?logo=mariadb&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![AdminLTE](https://img.shields.io/badge/AdminLTE-4-3C8DBC)
![Security](https://img.shields.io/badge/Security-CSRF%20%7C%20RBAC%20%7C%20PRG-success)

</div>

---

## 📖 Daftar Isi

1. [Tentang DIGI](#-tentang-digi)
2. [Kenapa DIGI?](#-kenapa-digi)
3. [Fitur](#-fitur)
4. [Tampilan: AdminLTE](#-tampilan-adminlte)
5. [Fast Load](#-fast-load)
6. [Secure by Design](#-secure-by-design)
7. [Arsitektur MVC](#-arsitektur-mvc)
8. [Struktur Folder](#-struktur-folder)
9. [Instalasi (Ready to Use)](#-instalasi-ready-to-use)
10. [Membuat Modul Baru (Panduan Pemula)](#-membuat-modul-baru-panduan-pemula)
11. [Konvensi Kode](#-konvensi-kode)
12. [Troubleshooting](#-troubleshooting)
13. [Credits](#-credits)

---

## 🎯 Tentang DIGI

**DIGI** adalah fondasi aplikasi web internal pabrik/kantor: dashboard, input data harian, checklist, KPI, logistik, quality, dan modul lain cukup ditambahkan sebagai *modul* tanpa menyentuh inti aplikasi.

Login, hak akses, navigasi, layout, dan keamanan **sudah disiapkan**. Developer cukup fokus pada logika bisnis modulnya.
Load SQL File yang ada di storage untuk mendapatkan setup database digi dan tabel standard berikut dengan login administrator dan user.
Login dengan Admin20765 (p:angka1234) untuk mendapatkan akses penuh termasuk menambah modul dan menambah user.

```
Login ─► Gerbang Keamanan ─► Daftar Modul (sesuai Role) ─► Modul ─► Data
```

---

## 💡 Kenapa DIGI?

| | |
|---|---|
| ⚡ **Fast Load** | Pindah modul tanpa reload halaman (AJAX). Hanya isi modul yang dimuat. |
| 🔒 **Secure** | CSRF, RBAC, prepared statement, session hardening, anti-LFI, anti brute force. |
| 🧩 **Modular** | Tambah modul = buat 1 folder + daftar lewat UI. Tanpa edit router pusat. |
| 🎨 **Modern UI** | AdminLTE 4 + Bootstrap 5, responsif, dark mode, cocok untuk layar lobby. |
| 🧱 **MVC Sederhana** | Tanpa framework berat, mudah dipahami pemula, tetap rapi. |
| ✅ **Ready to Use** | Modul User, Role, dan Register Modul sudah tersedia. |

---

## ✨ Fitur

### 🔐 Autentikasi
- Login dengan **username / NIK / email**
- Password **bcrypt** + rehash otomatis
- **Kunci akun** setelah 5x gagal (15 menit)
- **Wajib ganti password** saat login pertama / setelah reset
- **Idle timeout** 50 menit
- Logout otomatis bila akun dinonaktifkan, dihapus, atau password direset admin
- Ganti foto profil (crop & resize otomatis)

### 👥 Modul User
- Tambah, edit, nonaktifkan, hapus (soft delete)
- **Reset password** dengan password sementara (tampil sekali)
- **Assign multi-role** per user
- Proteksi: admin tidak bisa mengunci akunnya sendiri, minimal selalu ada 1 administrator aktif

### 🛡️ Modul Role
- Master role (kode + nama)
- Lihat user pemilik role & modul yang bisa diakses
- Role yang masih dipakai tidak bisa dihapus (modul Home dikecualikan)

### 🧩 Modul Register Modul
- Daftarkan modul baru: plant, group sidebar, title, icon, folder, layout
- Pilihan folder & layout **di-scan dari server** (bukan diketik manual)
- Atur hak akses per role dengan **3 level**:

| Level | Hak |
|---|---|
| — | Tidak bisa akses (tidak muncul di sidebar) |
| **Read** | Hanya melihat |
| **Write** | Melihat, tambah, edit |
| **Full** | Write + hapus / aksi kritis |

> User dengan banyak role otomatis mendapat **level tertinggi**.

### 🧭 Navigasi & Layout
- Sidebar dinamis per group, **otomatis difilter sesuai role**
- Breadcrumb & judul ikut berubah tanpa reload
- Error di satu modul **tidak merusak** layout/footer (ditampilkan kartu error + kode referensi)

---

## 🎨 Tampilan: AdminLTE

DIGI memakai **[AdminLTE 4](https://adminlte.io)** (lisensi MIT) sebagai kerangka UI.

**Keunggulan AdminLTE:**
- Dibangun di atas **Bootstrap 5** → komponen lengkap (card, modal, table, form, badge)
- **Responsif** dari HP sampai video wall
- **Dark mode** & sidebar collapsible bawaan
- Ringan, tanpa jQuery wajib di core v4
- Dokumentasi dan komunitas besar

---

## ⚡ Fast Load

| Teknik | Efek |
|---|---|
| **Navigasi AJAX** (`openPage2`) | Klik menu hanya memuat isi modul, CSS/JS/navbar/sidebar tidak dimuat ulang |
| **Cache daftar modul di session** (TTL 5 menit) | Query RBAC tidak dijalankan di setiap klik |
| **Foto profil di-resize** ke 400×400 JPG | ~30–50 KB, bukan foto HP 4 MB |
| **Output buffering per modul** | Render bersih, tanpa HTML setengah jadi |
| **Prepared statement + index DB** | Query cepat & konsisten |

---

## 🔒 Secure by Design

Keamanan bukan tambahan, melainkan **bawaan arsitektur**.

| Ancaman | Perlindungan di DIGI | Kenapa aman |
|---|---|---|
| **SQL Injection** | 100% prepared statement (mysqli) | Input tidak pernah digabung ke string SQL |
| **XSS** | Semua output lewat `auth_e()` (`htmlspecialchars`), CSP + nonce di halaman login | Script dari input user tidak dieksekusi browser |
| **CSRF** | Token acak per session di setiap POST/AJAX, cek dengan `hash_equals` | Situs lain tidak bisa membaca token, request palsu ditolak |
| **Brute force** | Kunci akun 5x gagal / 15 menit | Tebak password massal tidak praktis |
| **User enumeration** | Pesan error seragam + dummy hash | Penyerang tidak bisa tahu username mana yang valid |
| **Session hijack / fixation** | `HttpOnly`, `SameSite=Lax`, `Secure` (HTTPS), regenerate ID saat login & tiap 15 menit, session diikat ke User-Agent | Cookie sulit dicuri & dipakai ulang |
| **Akses tanpa izin (RBAC)** | Daftar modul difilter DB per role, aksi AJAX selalu cek ulang ke DB | Menyembunyikan tombol bukan satu-satunya proteksi |
| **Local File Inclusion** | Browser hanya kirim **nama modul**; path folder divalidasi regex + `realpath` + CHECK constraint DB | File di luar `pages/` mustahil di-include |
| **IDOR** | Identitas user di browser memakai UUID (`public_id`), bukan id angka | ID tidak bisa ditebak berurutan |
| **Akses langsung file** | `defined('DIGI_APP') \|\| exit;` + `.htaccess Require all denied` | File modul tidak bisa dibuka lewat URL |
| **Upload berbahaya** | Validasi isi gambar, **encode ulang via GD**, nama file UUID, folder tanpa eksekusi PHP | EXIF & payload tersembunyi terbuang |
| **Kebocoran error** | Detail hanya ke log, user melihat kode referensi | Path server & query tidak terlihat |
| **URL manipulation** | Semua navigasi POST + PRG, URL selalu `/digi/` | Tidak ada parameter di address bar untuk diutak-atik |

---

## 🧱 Arsitektur MVC

DIGI memakai **MVC ringan** tanpa framework. Setiap modul punya pembagian tugas yang tegas:

| Lapisan | File | Tugas | Aturan |
|---|---|---|---|
| **Router** | `index.php` | Memilih aksi / tampilan | Tanpa logika bisnis |
| **Controller** | `controller.php` | Alur: validasi, cek akses, panggil model, pilih view | **Tanpa SQL** |
| **Model** | `model.php` | Semua query database | **Tanpa echo/HTML** |
| **View** | `view_*.php` | Tampilan HTML | **Tidak mengakses DB** |

### Alur request

```
Browser
  │  POST /digi/  (app_action, modul, _csrf, ...)
  ▼
digi/index.php ── bootstrap (session + header keamanan)
  │            ── koneksi DB
  │            ── gerbang login (guard)
  │            ── system/app.php (RBAC + resolver modul)
  ▼
pages/<modul>/index.php  (ROUTER)
  ├─ APP_IS_ACTION ? → controller->handle()  → JSON
  └─ tampilan       → controller->index()   → view_*.php → HTML
```

### Tiga jenis request

| `app_action` | Jenis | Respons |
|---|---|---|
| `nav` | Pindah modul (non-AJAX) | Redirect 303 (PRG) |
| `load` | Pindah modul (AJAX) | HTML isi modul |
| `act` | Aksi modul: simpan/hapus/dll (AJAX) | JSON |

---

## 📁 Struktur Folder

```
digi/
├── index.php                  # Entry point tunggal
├── system/
│   ├── conn.php               # Koneksi DB (TIDAK di-commit)
│   ├── conn.example.php       # Contoh koneksi
│   ├── app.php                # Resolver modul + RBAC + render
│   └── profile.php            # Upload foto profil
├── menu/
│   ├── sidebar.php            # Sidebar dinamis
│   ├── navbar_blank.php       # Navbar + breadcrumb
│   └── user.php               # Dropdown user
├── dist/
│   └── view.php               # Layout utama AdminLTE
├── public/
│   ├── img/                   # Logo & aset
│   └── foto_user/             # Foto profil (UUID.jpg)
└── pages/
    ├── _login/                # Login, guard, ganti password
    ├── _home/                 # Halaman Home
    ├── _registerModul/        # Register Modul + hak akses
    ├── user/                  # Manajemen user
    └── roles/                 # Manajemen role
```

---

## 🚀 Instalasi (Ready to Use)

### Kebutuhan
- PHP **8.1+** dengan ekstensi `mysqli`, `gd` (opsional `exif`)
- MariaDB **10.5+** / MySQL 8
- Apache dengan `AllowOverride All` (untuk `.htaccess`)

### Langkah

**1. Clone**
```bash
git clone https://github.com/setiyosayogyo/digi.git
```

**2. Konfigurasi `php.ini`**
```ini
extension=gd
extension=exif
date.timezone = Asia/Jakarta
display_errors = Off
log_errors = On
```

**3. Koneksi database**
```bash
copy system\conn.example.php system\conn.php
```
Isi host, user, password, dan nama database. Gunakan **user DB khusus aplikasi**, jangan `root`.

**4. Buat tabel**
Jalankan script SQL: `tm_users`, `tm_role`, `tm_user_role`, `tm_modul`, `tm_modul_role`.

**5. Buat admin pertama**
```bash
php -r "echo password_hash('PasswordAwal#2026', PASSWORD_DEFAULT);"
```
```sql
INSERT INTO tm_users (public_id, username, nama, password, must_change_password)
VALUES (UUID(), 'admin', 'Administrator', '<hash>', 1);

INSERT INTO tm_user_role (user_id, role_id)
SELECT u.id, r.id FROM tm_users u JOIN tm_role r ON r.kode = 'ADMINISTRATOR'
WHERE u.username = 'admin';
```

**6. Buka** `http://localhost/digi/` → login → ganti password → selesai ✅

---

## 🛠️ Membuat Modul Baru (Panduan Pemula)

Contoh: modul **Checklist** di `pages/checklist/`.

### Langkah 1: Buat folder dan 4 file

```
pages/checklist/
├── index.php
├── controller.php
├── model.php
└── view_index.php
```

### Langkah 2: `index.php` (Router)

```php
<?php
/**
 * MODULE : Checklist
 * FILE   : index.php (ROUTER)
 * Tugas  : memilih jalur. Tidak ada logika bisnis di sini.
 */
defined('DIGI_APP') || exit;              // tolak akses langsung lewat URL

require_once __DIR__ . '/controller.php';
$controller = new ChecklistController($mysqli);   // $mysqli disediakan oleh sistem

// A. Aksi AJAX (simpan, hapus, ...) → JSON
//    APP_IS_ACTION dibuat oleh SERVER setelah cek AJAX + CSRF + RBAC
if (defined('APP_IS_ACTION')) {
    $controller->handle((string)($_POST['do'] ?? ''));
    return;
}

// B. Tampilan → HTML
$controller->index();
```

### Langkah 3: `controller.php` (Alur)

```php
<?php
/**
 * MODULE : Checklist
 * FILE   : controller.php
 * Aturan : TIDAK ADA SQL di sini. Semua query lewat model.
 */
defined('DIGI_APP') || exit;
require_once __DIR__ . '/model.php';

class ChecklistController
{
    const SELF_MODUL = 'checklist';       // HARUS sama dengan nama_modul di tm_modul

    private $model;
    private $acc;                         // level akses user: 0/1/2/3

    public function __construct($mysqli)
    {
        $this->model = new ChecklistModel($mysqli);
        $this->acc   = app_access(self::SELF_MODUL);
    }

    // Tampilan daftar (minimal Read)
    public function index()
    {
        if ($this->acc < ACC_READ) {
            echo '<div class="alert alert-danger m-3">Akses ditolak.</div>';
            return;
        }
        $rows     = $this->model->getAll();          // ambil data
        $canWrite = $this->acc >= ACC_WRITE;          // kirim info akses ke view
        require __DIR__ . '/view_index.php';          // tampilkan
    }

    // Aksi AJAX
    public function handle(string $do)
    {
        if ($do === 'save') {
            // WAJIB cek akses di server, bukan hanya sembunyikan tombol
            if ($this->acc < ACC_WRITE) $this->json(403, false, 'Akses tidak cukup.');

            $nama = trim((string)($_POST['nama'] ?? ''));
            if ($nama === '') $this->json(422, false, 'Nama wajib diisi.');

            $this->model->insert($nama, (int)auth_user('user_id'));
            $this->json(200, true, 'Tersimpan.');
        }
        $this->json(400, false, 'Aksi tidak dikenal.');
    }

    private function json(int $code, bool $ok, string $msg)
    {
        http_response_code($code);
        echo json_encode(['success' => $ok, 'message' => $msg]);
        exit;
    }
}
```

### Langkah 4: `model.php` (Database)

```php
<?php
/**
 * MODULE : Checklist
 * FILE   : model.php
 * Aturan : SEMUA query di sini, SELALU prepared statement, tanpa echo/HTML.
 */
defined('DIGI_APP') || exit;

class ChecklistModel
{
    private $db;

    public function __construct(mysqli $mysqli) { $this->db = $mysqli; }

    public function getAll(): array
    {
        $res = $this->db->query("SELECT id, nama, created FROM tr_checklist ORDER BY id DESC");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function insert(string $nama, int $by): void
    {
        // tanda ? = placeholder, data diikat terpisah → aman dari SQL injection
        $stmt = $this->db->prepare("INSERT INTO tr_checklist (nama, created_by) VALUES (?, ?)");
        $stmt->bind_param('si', $nama, $by);          // s = string, i = integer
        $stmt->execute();
        $stmt->close();
    }
}
```

### Langkah 5: `view_index.php` (Tampilan)

```php
<?php
/**
 * MODULE : Checklist
 * FILE   : view_index.php
 * Aturan : TIDAK akses DB. Data dari controller. Output SELALU lewat auth_e().
 */
defined('DIGI_APP') || exit;
?>
<div class="container-fluid py-3">

    <?php if ($canWrite) : ?>
    <form id="frmCek" class="d-flex gap-2 mb-3">
        <input type="text" name="nama" class="form-control" placeholder="Nama checklist" required>
        <button class="btn btn-primary">Simpan</button>
    </form>
    <?php endif; ?>

    <table class="table table-bordered">
        <?php foreach ($rows as $r) : ?>
            <tr><td><?= auth_e($r['nama']) ?></td><td><?= auth_e($r['created']) ?></td></tr>
        <?php endforeach; ?>
    </table>
</div>

<script>
// .off().on() → event tidak dobel saat modul dimuat ulang via AJAX
$(document).off('submit.cek').on('submit.cek', '#frmCek', function (e) {
    e.preventDefault();
    $.post(APP.base, {
        app_action: 'act',                                   // jenis: aksi modul
        modul: 'checklist',                                  // nama modul
        _csrf: $('meta[name=csrf]').attr('content'),         // token CSRF wajib
        do: 'save',
        nama: $(this).find('[name=nama]').val()
    }, 'json')
    .done(function () { openPage2('checklist', 'i'); })     // muat ulang tanpa refresh
    .fail(function (x) { alert((x.responseJSON || {}).message || 'Gagal'); });
});
</script>
```

### Langkah 6: Daftarkan lewat UI

Login sebagai admin → menu **Modul** → **Tambah Modul**:
- Nama modul: `checklist`
- Directory: pilih `checklist`
- Atur role & level akses
- Simpan → menu langsung muncul di sidebar 🎉

### Tombol navigasi antar modul

```html
<button class="btn btn-sm btn-primary js-nav" data-modul="checklist" data-menu="a">Tambah</button>
<button class="btn btn-sm btn-warning js-nav" data-modul="checklist" data-menu="e" data-id="123">Edit</button>
```

---

## 📏 Konvensi Kode

| Aturan | Contoh |
|---|---|
| Baris pertama setiap file PHP | `defined('DIGI_APP') \|\| exit;` |
| Output ke HTML | `<?= auth_e($data) ?>` |
| Data user login | `auth_user('nama')`, `auth_user('user_id')` |
| Cek akses modul | `app_access('nama_modul') >= ACC_WRITE` |
| Query | Selalu `prepare()` + `bind_param()` |
| Event JS | `$(document).off('x.ns').on('x.ns', selector, fn)` |
| Tombol navigasi | `class="js-nav" data-modul="..." data-menu="..."` |
| File PHP murni | Tanpa penutup `?>` di akhir file |
| Jangan pernah | `print_r($_SESSION)`, `include $_GET[...]`, query string gabungan |

---

## 🩺 Troubleshooting

| Gejala | Solusi |
|---|---|
| Tampil "Kode referensi: XXXX" | Cari kode di log: `Select-String -Path "C:\...\logs\*.log" -Pattern "XXXX" -Context 0,8` |
| Klik menu tidak pindah | F12 → Network. 403 = `data-modul` tidak sama dengan `nama_modul` di `tm_modul` |
| "Akses ditolak" setelah ubah role | Hapus cookie `DIGISESSID`, login ulang |
| Upload foto 500 | Aktifkan `extension=gd`, cek `extension_dir`, restart Apache |
| 403 Forbidden file statis | Pastikan file ada; folder `system/`, `menu/`, `pages/_login/` memang diblokir |

---

## 🙏 Credits

- UI: **[AdminLTE](https://adminlte.io)** by ColorlibHQ (MIT License)
- Framework CSS: **[Bootstrap](https://getbootstrap.com)** (MIT License)
- Icons: **[Bootstrap Icons](https://icons.getbootstrap.com)** (MIT License)

<div align="center">

Crafted with ❤️ & ☕ by **[Setiyo Sayogyo](https://github.com/setiyosayogyo)**

*Banyuwangi · 2026*

</div>
