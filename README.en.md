<div align="center">

# 🏭 DIGI — Digital Plant Dashboard

**A fast, secure, ready-to-use internal web platform for digitalizing plant operations.**

Built with native PHP (MVC) · MySQL/MariaDB · Bootstrap 5 · **AdminLTE 4** · jQuery

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-10.x-003545?logo=mariadb&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![AdminLTE](https://img.shields.io/badge/AdminLTE-4-3C8DBC)
![Security](https://img.shields.io/badge/Security-CSRF%20%7C%20RBAC%20%7C%20PRG-success)

🌐 **English** · [Bahasa Indonesia](README.md)

</div>

---

## 📖 Table of Contents

1. [About DIGI](#-about-digi)
2. [Why DIGI?](#-why-digi)
3. [Features](#-features)
4. [UI: AdminLTE](#-ui-adminlte)
5. [Fast Load](#-fast-load)
6. [Secure by Design](#-secure-by-design)
7. [MVC Architecture](#-mvc-architecture)
8. [Folder Structure](#-folder-structure)
9. [Installation (Ready to Use)](#-installation-ready-to-use)
10. [Building a New Module (Beginner Guide)](#-building-a-new-module-beginner-guide)
11. [Coding Conventions](#-coding-conventions)
12. [Troubleshooting](#-troubleshooting)
13. [Credits](#-credits)

---

## 🎯 About DIGI

**DIGI** is the foundation for internal plant web applications. Dashboards, daily data input, checklists, KPIs, logistics, quality, and other features are simply added as *modules*, without touching the application core.

Login, access control, navigation, layout, and security are **already in place**. Developers only need to focus on the business logic of each module.

```
Login ─► Security Gate ─► Module List (by Role) ─► Module ─► Data
```

---

## 💡 Why DIGI?

| | |
|---|---|
| ⚡ **Fast Load** | Switch modules without a page reload (AJAX). Only the module content is loaded. |
| 🔒 **Secure** | CSRF, RBAC, prepared statements, session hardening, anti-LFI, brute-force protection. |
| 🧩 **Modular** | New module = create 1 folder + register it in the UI. No central router edits. |
| 🎨 **Modern UI** | AdminLTE 4 + Bootstrap 5, responsive, dark mode, works on lobby screens. |
| 🧱 **Simple MVC** | No heavy framework. Easy for beginners, still clean and structured. |
| ✅ **Ready to Use** | User, Role, and Register Module modules are included. |

---

## ✨ Features

### 🔐 Authentication
- Login with **username / employee ID (NIK) / email**
- **bcrypt** passwords + automatic rehash
- **Account lock** after 5 failed attempts (15 minutes)
- **Forced password change** on first login / after reset
- **Idle timeout** of 50 minutes
- Automatic logout when the account is disabled, deleted, or its password is reset by an admin
- Profile photo upload (automatic crop & resize)

### 👥 User Module
- Add, edit, disable, delete (soft delete)
- **Password reset** with a temporary password (shown once)
- **Multi-role assignment** per user
- Safeguards: admins cannot lock their own account, and at least 1 active administrator always remains

### 🛡️ Role Module
- Role master data (code + name)
- View users holding a role and the modules it can access
- Roles still in use cannot be deleted (Home module excluded)

### 🧩 Register Module
- Register new modules: plant, sidebar group, title, icon, folder, layout
- Folder & layout options are **scanned from the server** (not typed manually)
- Per-role access with **3 levels**:

| Level | Rights |
|---|---|
| — | No access (hidden from sidebar) |
| **Read** | View only |
| **Write** | View, add, edit |
| **Full** | Write + delete / critical actions |

> Users with multiple roles automatically get the **highest level**.

### 🧭 Navigation & Layout
- Dynamic sidebar grouped by module group, **filtered by role**
- Breadcrumb & page title update without reload
- An error in one module **does not break** the layout/footer (an error card with a reference code is shown instead)

---

## 🎨 UI: AdminLTE

DIGI uses **[AdminLTE 4](https://adminlte.io)** (MIT License) as its UI framework.

**Why AdminLTE:**
- Built on **Bootstrap 5** → complete components (cards, modals, tables, forms, badges)
- **Responsive** from phones to video walls
- Built-in **dark mode** & collapsible sidebar
- Lightweight, no jQuery required in v4 core
- Large documentation and community

---

## ⚡ Fast Load

| Technique | Effect |
|---|---|
| **AJAX navigation** (`openPage2`) | Clicking a menu loads only the module content; CSS/JS/navbar/sidebar are not reloaded |
| **Module list cached in session** (5-minute TTL) | RBAC queries do not run on every click |
| **Profile photos resized** to 400×400 JPG | ~30–50 KB instead of a 4 MB phone photo |
| **Per-module output buffering** | Clean rendering, no half-rendered HTML |
| **Prepared statements + DB indexes** | Fast, consistent queries |

---

## 🔒 Secure by Design

Security is not an add-on; it is **built into the architecture**.

| Threat | Protection in DIGI | Why it is safe |
|---|---|---|
| **SQL Injection** | 100% prepared statements (mysqli) | User input is never concatenated into SQL strings |
| **XSS** | All output goes through `auth_e()` (`htmlspecialchars`), CSP + nonce on the login page | Scripts from user input are never executed by the browser |
| **CSRF** | Random per-session token on every POST/AJAX, checked with `hash_equals` | Other sites cannot read the token, so forged requests are rejected |
| **Brute force** | Account lock after 5 failures / 15 minutes | Mass password guessing becomes impractical |
| **User enumeration** | Uniform error messages + dummy hash | Attackers cannot tell which usernames exist |
| **Session hijacking / fixation** | `HttpOnly`, `SameSite=Lax`, `Secure` (HTTPS), ID regenerated on login & every 15 minutes, session bound to User-Agent | Cookies are hard to steal and reuse |
| **Unauthorized access (RBAC)** | Module list filtered in the DB by role; AJAX actions always re-check the DB | Hiding buttons is never the only protection |
| **Local File Inclusion** | The browser only sends a **module name**; folder paths are validated with regex + `realpath` + DB CHECK constraints | Files outside `pages/` can never be included |
| **IDOR** | Users are identified in the browser by UUID (`public_id`), not numeric IDs | IDs cannot be guessed sequentially |
| **Direct file access** | `defined('DIGI_APP') \|\| exit;` + `.htaccess Require all denied` | Module files cannot be opened by URL |
| **Malicious uploads** | Image content validation, **re-encoded via GD**, UUID file names, no PHP execution in the folder | EXIF data & hidden payloads are discarded |
| **Error leakage** | Details go to the log only; users see a reference code | Server paths and queries are never exposed |
| **URL manipulation** | All navigation uses POST + PRG; the URL always stays `/digi/` | No address-bar parameters to tamper with |

---

## 🧱 MVC Architecture

DIGI uses a **lightweight MVC** pattern without a framework. Each module has clearly separated responsibilities:

| Layer | File | Responsibility | Rule |
|---|---|---|---|
| **Router** | `index.php` | Chooses the action / view | No business logic |
| **Controller** | `controller.php` | Flow: validation, access checks, call model, choose view | **No SQL** |
| **Model** | `model.php` | All database queries | **No echo/HTML** |
| **View** | `view_*.php` | HTML output | **No DB access** |

### Request flow

```
Browser
  │  POST /digi/  (app_action, modul, _csrf, ...)
  ▼
digi/index.php ── bootstrap (session + security headers)
  │            ── DB connection
  │            ── login gate (guard)
  │            ── system/app.php (RBAC + module resolver)
  ▼
pages/<module>/index.php  (ROUTER)
  ├─ APP_IS_ACTION ? → controller->handle()  → JSON
  └─ view            → controller->index()   → view_*.php → HTML
```

### Three request types

| `app_action` | Type | Response |
|---|---|---|
| `nav` | Switch module (non-AJAX) | 303 redirect (PRG) |
| `load` | Switch module (AJAX) | Module HTML |
| `act` | Module action: save/delete/etc. (AJAX) | JSON |

---

## 📁 Folder Structure

```
digi/
├── index.php                  # Single entry point
├── system/
│   ├── conn.php               # DB connection (NOT committed)
│   ├── conn.example.php       # Connection template
│   ├── app.php                # Module resolver + RBAC + rendering
│   └── profile.php            # Profile photo upload
├── menu/
│   ├── sidebar.php            # Dynamic sidebar
│   ├── navbar_blank.php       # Navbar + breadcrumb
│   └── user.php               # User dropdown
├── dist/
│   └── view.php               # Main AdminLTE layout
├── public/
│   ├── img/                   # Logos & assets
│   └── foto_user/             # Profile photos (UUID.jpg)
└── pages/
    ├── _login/                # Login, guard, change password
    ├── _home/                 # Home page
    ├── _registerModul/        # Register Module + access rights
    ├── user/                  # User management
    └── roles/                 # Role management
```

---

## 🚀 Installation (Ready to Use)

### Requirements
- PHP **8.1+** with `mysqli` and `gd` extensions (`exif` optional)
- MariaDB **10.5+** / MySQL 8
- Apache with `AllowOverride All` (for `.htaccess`)

### Steps

**1. Clone**
```bash
git clone https://github.com/setiyosayogyo/digi.git
```

**2. Configure `php.ini`**
```ini
extension=gd
extension=exif
date.timezone = Asia/Jakarta
display_errors = Off
log_errors = On
```

**3. Database connection**
```bash
copy system\conn.example.php system\conn.php
```
Fill in host, user, password, and database name. Use a **dedicated application DB user**, never `root`.

**4. Create tables**
Run the SQL script: `tm_users`, `tm_role`, `tm_user_role`, `tm_modul`, `tm_modul_role`.

**5. Create the first admin**
```bash
php -r "echo password_hash('InitialPassword#2026', PASSWORD_DEFAULT);"
```
```sql
INSERT INTO tm_users (public_id, username, nama, password, must_change_password)
VALUES (UUID(), 'admin', 'Administrator', '<hash>', 1);

INSERT INTO tm_user_role (user_id, role_id)
SELECT u.id, r.id FROM tm_users u JOIN tm_role r ON r.kode = 'ADMINISTRATOR'
WHERE u.username = 'admin';
```

**6. Open** `http://localhost/digi/` → log in → change password → done ✅

---

## 🛠️ Building a New Module (Beginner Guide)

Example: a **Checklist** module in `pages/checklist/`.

### Step 1: Create the folder and 4 files

```
pages/checklist/
├── index.php
├── controller.php
├── model.php
└── view_index.php
```

### Step 2: `index.php` (Router)

```php
<?php
/**
 * MODULE : Checklist
 * FILE   : index.php (ROUTER)
 * Task   : choose the path. No business logic here.
 */
defined('DIGI_APP') || exit;              // block direct access via URL

require_once __DIR__ . '/controller.php';
$controller = new ChecklistController($mysqli);   // $mysqli is provided by the system

// A. AJAX actions (save, delete, ...) → JSON
//    APP_IS_ACTION is set by the SERVER after AJAX + CSRF + RBAC checks
if (defined('APP_IS_ACTION')) {
    $controller->handle((string)($_POST['do'] ?? ''));
    return;
}

// B. View → HTML
$controller->index();
```

### Step 3: `controller.php` (Flow)

```php
<?php
/**
 * MODULE : Checklist
 * FILE   : controller.php
 * Rule   : NO SQL here. All queries go through the model.
 */
defined('DIGI_APP') || exit;
require_once __DIR__ . '/model.php';

class ChecklistController
{
    const SELF_MODUL = 'checklist';       // MUST match nama_modul in tm_modul

    private $model;
    private $acc;                         // user access level: 0/1/2/3

    public function __construct($mysqli)
    {
        $this->model = new ChecklistModel($mysqli);
        $this->acc   = app_access(self::SELF_MODUL);
    }

    // List view (requires at least Read)
    public function index()
    {
        if ($this->acc < ACC_READ) {
            echo '<div class="alert alert-danger m-3">Access denied.</div>';
            return;
        }
        $rows     = $this->model->getAll();          // fetch data
        $canWrite = $this->acc >= ACC_WRITE;          // pass access info to the view
        require __DIR__ . '/view_index.php';          // render
    }

    // AJAX actions
    public function handle(string $do)
    {
        if ($do === 'save') {
            // ALWAYS check access on the server, not just by hiding buttons
            if ($this->acc < ACC_WRITE) $this->json(403, false, 'Insufficient access.');

            $nama = trim((string)($_POST['nama'] ?? ''));
            if ($nama === '') $this->json(422, false, 'Name is required.');

            $this->model->insert($nama, (int)auth_user('user_id'));
            $this->json(200, true, 'Saved.');
        }
        $this->json(400, false, 'Unknown action.');
    }

    private function json(int $code, bool $ok, string $msg)
    {
        http_response_code($code);
        echo json_encode(['success' => $ok, 'message' => $msg]);
        exit;
    }
}
```

### Step 4: `model.php` (Database)

```php
<?php
/**
 * MODULE : Checklist
 * FILE   : model.php
 * Rule   : ALL queries here, ALWAYS prepared statements, no echo/HTML.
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
        // ? = placeholder; data is bound separately → safe from SQL injection
        $stmt = $this->db->prepare("INSERT INTO tr_checklist (nama, created_by) VALUES (?, ?)");
        $stmt->bind_param('si', $nama, $by);          // s = string, i = integer
        $stmt->execute();
        $stmt->close();
    }
}
```

### Step 5: `view_index.php` (View)

```php
<?php
/**
 * MODULE : Checklist
 * FILE   : view_index.php
 * Rule   : NO DB access. Data comes from the controller. Output ALWAYS via auth_e().
 */
defined('DIGI_APP') || exit;
?>
<div class="container-fluid py-3">

    <?php if ($canWrite) : ?>
    <form id="frmCek" class="d-flex gap-2 mb-3">
        <input type="text" name="nama" class="form-control" placeholder="Checklist name" required>
        <button class="btn btn-primary">Save</button>
    </form>
    <?php endif; ?>

    <table class="table table-bordered">
        <?php foreach ($rows as $r) : ?>
            <tr><td><?= auth_e($r['nama']) ?></td><td><?= auth_e($r['created']) ?></td></tr>
        <?php endforeach; ?>
    </table>
</div>

<script>
// .off().on() → events are not duplicated when the module reloads via AJAX
$(document).off('submit.cek').on('submit.cek', '#frmCek', function (e) {
    e.preventDefault();
    $.post(APP.base, {
        app_action: 'act',                                   // request type: module action
        modul: 'checklist',                                  // module name
        _csrf: $('meta[name=csrf]').attr('content'),         // required CSRF token
        do: 'save',
        nama: $(this).find('[name=nama]').val()
    }, 'json')
    .done(function () { openPage2('checklist', 'i'); })     // reload content without refresh
    .fail(function (x) { alert((x.responseJSON || {}).message || 'Failed'); });
});
</script>
```

### Step 6: Register it in the UI

Log in as admin → **Module** menu → **Add Module**:
- Module name: `checklist`
- Directory: select `checklist`
- Set roles & access levels
- Save → the menu appears in the sidebar 🎉

### Navigation buttons between modules

```html
<button class="btn btn-sm btn-primary js-nav" data-modul="checklist" data-menu="a">Add</button>
<button class="btn btn-sm btn-warning js-nav" data-modul="checklist" data-menu="e" data-id="123">Edit</button>
```

---

## 📏 Coding Conventions

| Rule | Example |
|---|---|
| First line of every PHP file | `defined('DIGI_APP') \|\| exit;` |
| HTML output | `<?= auth_e($data) ?>` |
| Logged-in user data | `auth_user('nama')`, `auth_user('user_id')` |
| Module access check | `app_access('module_name') >= ACC_WRITE` |
| Queries | Always `prepare()` + `bind_param()` |
| JS events | `$(document).off('x.ns').on('x.ns', selector, fn)` |
| Navigation buttons | `class="js-nav" data-modul="..." data-menu="..."` |
| Pure PHP files | No closing `?>` at the end of the file |
| Never | `print_r($_SESSION)`, `include $_GET[...]`, concatenated SQL strings |

---

## 🩺 Troubleshooting

| Symptom | Solution |
|---|---|
| "Reference code: XXXX" is shown | Search the code in the log: `Select-String -Path "C:\...\logs\*.log" -Pattern "XXXX" -Context 0,8` |
| Menu click does not switch module | F12 → Network. 403 = `data-modul` does not match `nama_modul` in `tm_modul` |
| "Access denied" after changing roles | Delete the `DIGISESSID` cookie and log in again |
| Photo upload returns 500 | Enable `extension=gd`, check `extension_dir`, restart Apache |
| 403 Forbidden on static files | Make sure the file exists; `system/`, `menu/`, `pages/_login/` are blocked on purpose |

---

## 🙏 Credits

- UI: **[AdminLTE](https://adminlte.io)** by ColorlibHQ (MIT License)
- CSS framework: **[Bootstrap](https://getbootstrap.com)** (MIT License)
- Icons: **[Bootstrap Icons](https://icons.getbootstrap.com)** (MIT License)

<div align="center">

Crafted with ❤️ & ☕ by **[Setiyo Sayogyo](https://github.com/setiyosayogyo)**

*Banyuwangi · 2026*

</div>
