<?php
/**
 * FILE : menu/user_menu (include di navbar)
 * User dropdown + ganti foto profil (AJAX → /digi/ app_action=foto_upload)
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;

$umName    = (string)auth_user('nama');
$umUser    = (string)auth_user('username');
$umImg     = foto_url_user();
$umDefault = AUTH_BASE . 'dist/assets/img/blank_user.png';
?>
<style>
  .user-header .foto-edit-wrap{ position:relative; display:inline-block; width:90px; height:90px; cursor:pointer; z-index:5; }
  .user-header .foto-edit-wrap img{ width:90px; height:90px; object-fit:cover; border:3px solid rgba(255,255,255,.2); }
  .foto-edit-overlay{ position:absolute; inset:0; border-radius:50%; background:rgba(0,0,0,.45); color:#fff;
    display:flex; flex-direction:column; align-items:center; justify-content:center;
    opacity:0; transition:opacity .2s ease; pointer-events:none; }
  .foto-edit-overlay small{ font-size:10px; margin-top:2px; line-height:1; }
  .foto-edit-wrap:hover .foto-edit-overlay, .foto-edit-wrap:focus-visible .foto-edit-overlay{ opacity:1; }
  .foto-edit-badge{ position:absolute; right:2px; bottom:2px; width:28px; height:28px; border-radius:50%;
    background:rgba(255,255,255,.95); color:#0d6efd; display:flex; align-items:center; justify-content:center;
    box-shadow:0 2px 6px rgba(0,0,0,.3); pointer-events:none; transition:transform .2s ease; }
  .foto-edit-wrap:hover .foto-edit-badge{ transform:scale(1.1); }
</style>

<!--begin::User Menu Dropdown-->
<li class="nav-item dropdown user-menu">
  <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
    <img src="<?= auth_e($umImg) ?>" class="user-image rounded-circle shadow js-foto-user" alt="User Image"
         data-fallback="<?= auth_e($umDefault) ?>">
    <span class="d-none d-md-inline"><?= auth_e($umName) ?></span>
  </a>
  <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
    <li class="user-header text-bg-primary">
      <div class="foto-edit-wrap" id="btnFotoProfil" role="button" tabindex="0" title="Klik untuk ganti foto">
        <img src="<?= auth_e($umImg) ?>" class="rounded-circle shadow js-foto-user" alt="User Image"
             data-fallback="<?= auth_e($umDefault) ?>">
        <span class="foto-edit-overlay" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
          <small>Ganti foto</small>
        </span>
        <span class="foto-edit-badge" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
        </span>
      </div>
      <p>
        <?= auth_e($umName) ?>
        <small><?= auth_e($umUser) ?></small>
      </p>
    </li>
    <li class="user-footer">
      <form method="post" action="<?= auth_e(AUTH_BASE) ?>" class="d-inline m-0">
        <input type="hidden" name="auth_action" value="cp_open">
        <?= auth_csrf_field() ?>
        <button type="submit" class="btn btn-default btn-flat"><i class="bi bi-key me-1"></i>Password</button>
      </form>
      <form method="post" action="<?= auth_e(AUTH_BASE) ?>" class="d-inline m-0">
        <input type="hidden" name="auth_action" value="logout">
        <?= auth_csrf_field() ?>
        <button type="submit" class="btn btn-warning btn-flat float-end"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
      </form>
    </li>
  </ul>

  <!-- Modal Upload Foto -->
  <div class="modal fade" id="modalFotoProfil" tabindex="-1" aria-labelledby="modalFotoProfilLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
      <form class="modal-content" id="formFotoProfil" novalidate>
        <div class="modal-header">
          <h6 class="modal-title" id="modalFotoProfilLabel">Ganti Foto Profil</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body text-center">
          <img id="previewFotoProfil" src="<?= auth_e($umImg) ?>" class="rounded-circle shadow mb-3"
               style="width:120px;height:120px;object-fit:cover;" alt="Preview" data-fallback="<?= auth_e($umDefault) ?>">
          <label for="inputFotoProfil" class="visually-hidden">Pilih foto</label>
          <input type="file" class="form-control form-control-sm" id="inputFotoProfil"
                 accept="image/jpeg,image/png,image/webp">
          <div class="form-text">JPG / PNG / WEBP, maks 2 MB</div>
          <div id="msgFotoProfil" class="small mt-2" aria-live="polite"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm" id="btnUploadFoto">Upload</button>
        </div>
      </form>
    </div>
  </div>

  <script>
  (function () {
    var modalEl = document.getElementById('modalFotoProfil');
    if (!modalEl || modalEl.dataset.init) return;
    modalEl.dataset.init = '1';
    document.body.appendChild(modalEl);                      // hindari z-index navbar

    var BASE    = <?= json_encode(AUTH_BASE) ?>;
    var trigger = document.getElementById('btnFotoProfil');
    var form    = document.getElementById('formFotoProfil');
    var input   = document.getElementById('inputFotoProfil');
    var preview = document.getElementById('previewFotoProfil');
    var msg     = document.getElementById('msgFotoProfil');
    var btn     = document.getElementById('btnUploadFoto');
    var MAX     = 2 * 1024 * 1024;
    var TYPES   = ['image/jpeg', 'image/png', 'image/webp'];
    var objUrl  = null;

    // fallback gambar rusak (pengganti onerror inline)
    document.querySelectorAll('img[data-fallback]').forEach(function (img) {
      img.addEventListener('error', function () {
        if (img.src.indexOf(img.dataset.fallback) === -1) img.src = img.dataset.fallback;
      });
    });

    function setMsg(text, type) {
      msg.textContent = text;
      msg.className = 'small mt-2 ' + (type === 'ok' ? 'text-success' : type === 'err' ? 'text-danger' : 'text-muted');
    }

    function openModal(e) {
      e.preventDefault();
      form.reset();
      preview.src = document.querySelector('.js-foto-user').src;
      setMsg('', '');
      btn.disabled = false;
      bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
    trigger.addEventListener('click', openModal);
    trigger.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') openModal(e); });

    input.addEventListener('change', function () {
      var f = input.files[0];
      if (!f) return;
      if (TYPES.indexOf(f.type) === -1) { setMsg('Format harus JPG, PNG, atau WEBP', 'err'); input.value = ''; return; }
      if (f.size > MAX)                 { setMsg('Ukuran file maksimal 2 MB', 'err');       input.value = ''; return; }
      if (objUrl) URL.revokeObjectURL(objUrl);
      objUrl = URL.createObjectURL(f);
      preview.src = objUrl;
      setMsg('', '');
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!input.files[0]) { setMsg('Pilih file terlebih dahulu', 'err'); return; }

      var fd = new FormData();
      fd.append('app_action', 'foto_upload');
      fd.append('_csrf', document.querySelector('meta[name=csrf]').content);
      fd.append('foto', input.files[0]);

      btn.disabled = true;
      setMsg('Mengupload...', '');

      fetch(BASE, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }   // wajib: dicek auth_is_ajax()
      })
      .then(function (r) {
        if (r.status === 401) { window.location.href = BASE; throw new Error('401'); }
        return r.text().then(function (t) {
          try { return JSON.parse(t); }
          catch (e) {
            console.log('Upload response (HTTP ' + r.status + '):', t);   // tampilkan pesan PHP mentah di console
            throw new Error('Response bukan JSON');
          }
        });
      })
      .then(function (res) {
        if (!res.success) { setMsg(res.message || 'Upload gagal', 'err'); btn.disabled = false; return; }
        document.querySelectorAll('.js-foto-user').forEach(function (img) { img.src = res.url; });
        setMsg(res.message, 'ok');
        setTimeout(function () { bootstrap.Modal.getInstance(modalEl).hide(); }, 800);
      })
      .catch(function (err) {
        if (err.message === '401') return;
        setMsg('Terjadi kesalahan saat upload', 'err');
        btn.disabled = false;
      });
    });
  })();
  </script>
</li>
<!--end::User Menu Dropdown-->