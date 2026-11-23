<style>
.btn-lst {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 16px;

    color: #fff !important;
    background: linear-gradient(135deg, #0d6efd, #0056d2);

    border-radius: 10px;
    text-decoration: none !important;
    font-size: 14px;
    font-weight: 600;

    box-shadow: 0 3px 8px rgba(13, 110, 253, 0.25);
    transition: all 0.2s ease;
}

.btn-lst:hover {
    color: #fff !important;
    transform: translateY(-1px);
    box-shadow: 0 5px 14px rgba(13, 110, 253, 0.35);
    background: linear-gradient(135deg, #0b5ed7, #084298);
}

.btn-lst:active {
    transform: translateY(0);
}
</style>
<!--begin::Header-->
<nav class="app-header navbar navbar-expand bg-body">
  <!--begin::Container-->
  <div class="container-fluid">
  
    <!--begin::Start Navbar Links-->
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button">
          <i class="bi bi-list"></i>
        </a>
      </li>
      <!-- <li class="nav-item d-none d-md-block"><a href="#" class="nav-link">Home</a></li> -->
      <!-- <li class="nav-item d-none d-md-block"><a href="#" class="nav-link">Contact</a></li> -->
    </ul>
    <h3 class="mb-0 js-page-title"><?= auth_e($title ?? '') ?></h3>
    <!--end::Start Navbar Links-->
    <!--begin::End Navbar Links-->
    
    <ul class="navbar-nav ms-auto align-items-center">
      <!--begin::Breadcrumb-->
      <!-- <li class="nav-item d-none d-md-flex align-items-center me-2">
        <ol class="breadcrumb breadcrumb-mini mb-0 flex-nowrap">
          <li class="breadcrumb-item text-uppercase text-muted js-page-group"><?= auth_e($_SESSION['menu']['group'] ?? '') ?></li>
          <li class="breadcrumb-item active fw-semibold js-page-title" aria-current="page"><?= auth_e($_SESSION['menu']['title'] ?? '') ?></li>
        </ol>
      </li> -->
      <!--end::Breadcrumb-->

      <!--begin::Fullscreen Toggle-->
      <li class="nav-item">
        <a class="nav-link" href="#" data-lte-toggle="fullscreen" title="Fullscreen">
          <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i>
          <i data-lte-icon="minimize" class="bi bi-fullscreen-exit" style="display: none"></i>
        </a>
      </li>
      <!--end::Fullscreen Toggle-->

      <?php include __DIR__ . '/user.php'; ?>
    </ul>

<style>
  .breadcrumb-mini { font-size: .78rem; white-space: nowrap; }
  .breadcrumb-mini .breadcrumb-item + .breadcrumb-item::before { content: "›"; padding: 0 .4rem; }
  .breadcrumb-mini .breadcrumb-item { max-width: 220px; overflow: hidden; text-overflow: ellipsis; }
</style>

    <!--end::End Navbar Links-->
  </div>
  <!--end::Container-->
</nav>
<!--end::Header-->