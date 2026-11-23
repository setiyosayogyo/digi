<?php
/**
 * FILE : menu/sidebar.php
 * Menu dari $appModules (sudah difilter RBAC di system/app.php)
 * ✅ TIDAK mengubah $_SESSION (sort dilakukan di salinan lokal)
 * ✅ Klik menu pakai .js-nav → handler di dist/view.php (AJAX + CSRF)
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;

$sbActive = (string)($_SESSION['menu']['modul'] ?? '');
$sbGroups = [];
foreach ($appModules as $sbName => $sbM) {                   // salinan lokal, key tetap aman
    if ((int)($sbM['hidden'] ?? 0) === 1) continue;
    $sbGroups[ucfirst(strtolower((string)$sbM['group']))][$sbName] = $sbM;
}
ksort($sbGroups, SORT_NATURAL | SORT_FLAG_CASE);              // urut nama group A-Z
?>
<!--begin::Sidebar-->
<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
  <!--begin::Sidebar Brand-->
  <div class="sidebar-brand">
    <a href="#" class="brand-link js-nav" data-modul="home" data-menu="i">
      <img src="<?= auth_e(AUTH_BASE) ?>public/img/logo_digi.png"
           alt="Logo" class="brand-image opacity-75"
           style="filter: brightness(0) invert(1);">
      <span class="brand-text fw-light">Digital</span>
    </a>
  </div>
  <!--end::Sidebar Brand-->

  <!--begin::Sidebar Wrapper-->
  <div class="sidebar-wrapper">
    <nav class="mt-2">
      <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview"
          role="navigation" aria-label="Main navigation" data-accordion="false" id="navigation">
        <?php foreach ($sbGroups as $sbGroup => $sbItems) :
            if ($sbGroup === 'Public') continue;
            $sbOpen = true;                                   // seperti versi lama: group selalu terbuka
        ?>
          <li class="nav-item <?= $sbOpen ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link">
              <i class="nav-icon bi bi-speedometer"></i>
              <p><?= auth_e($sbGroup) ?><i class="nav-arrow bi bi-chevron-right"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <?php foreach ($sbItems as $sbName => $sbM) : ?>
                <li class="nav-item">
                  <a href="#" class="nav-link js-nav <?= $sbName === $sbActive ? 'active' : '' ?>"
                     data-modul="<?= auth_e($sbName) ?>" data-menu="i">
                    <i class="nav-icon bi <?= auth_e($sbM['icon'] ?? 'bi-circle') ?>"></i>
                    <p><?= auth_e($sbM['title']) ?></p>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>
  </div>
  <!--end::Sidebar Wrapper-->
</aside>
<!--end::Sidebar-->
<?php unset($sbActive, $sbGroups, $sbGroup, $sbItems, $sbName, $sbM, $sbOpen); ?>