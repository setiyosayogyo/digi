<!doctype html>
<html lang="en">
<!--begin::Head-->

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="csrf" content="<?= auth_e($_SESSION['_csrf'] ?? '') ?>">
    <title><?= 'digi | ' . auth_e($title ?? '') ?></title>
  <!--begin::Accessibility Meta Tags-->
  <!-- <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" /> -->
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light dark" />
  <meta name="theme-color" content="#007bff" media="(prefers-color-scheme: light)" />
  <meta name="theme-color" content="#1a1a1a" media="(prefers-color-scheme: dark)" />
  <!--end::Accessibility Meta Tags-->
  <!--begin::Primary Meta Tags-->
  <meta name="title" content="Banyuwangi | Dashboard" />
  <meta name="author" content="Setiyo Sayogyo" />
  <!--end::Primary Meta Tags-->
  <!--begin::Accessibility Features-->
  <!-- Skip links will be dynamically added by accessibility.js -->
  <meta name="supported-color-schemes" content="light dark" />
  <!-- <link rel="preload" href="./dist/css/adminlte.css" as="style" /> -->
  <!--end::Accessibility Features-->
  <!--begin::Fonts-->
  <link rel="stylesheet" href="./dist/css/index.css" crossorigin="anonymous" media="print" onload="this.media='all'" />
  <!--end::Fonts-->

  <!-- DataTables CSS -->
  <link rel="stylesheet" href="./dist/css/jquery.dataTables.min.css" />

  <!--begin::Third Party Plugin(OverlayScrollbars)-->
  <link rel="stylesheet" href="./dist/css/overlayscrollbars.min.css" crossorigin="anonymous" />
  <!--end::Third Party Plugin(OverlayScrollbars)-->
  <!--begin::Third Party Plugin(Bootstrap Icons)-->
  <link rel="stylesheet" href="./dist/css/bootstrap-icons.min.css" crossorigin="anonymous" />
  <!--end::Third Party Plugin(Bootstrap Icons)-->
  <!--begin::Required Plugin(AdminLTE)-->
  <link rel="stylesheet" href="./dist/css/adminlte.css" />
  <!--end::Required Plugin(AdminLTE)-->
  <!-- apexcharts -->
  <!-- <link rel="stylesheet" href="./dist/css/apexcharts.css"
    integrity="sha256-4MX+61mt9NVvvuPjUWdUdyfZfxSB1/Rf9WtqRHgG5S0=" crossorigin="anonymous" /> -->
  <!-- jsvectormap -->
  <!-- <link rel="stylesheet" href="./dist/css/jsvectormap.min.css"
    integrity="sha256-+uGLJmmTKOqBr+2E6KDYs/NRsHxSkONXFHUL0fy2O/4=" crossorigin="anonymous" /> -->
  <!-- Jquery -->

  <!-- jQuery (sudah termasuk di AdminLTE) -->
  <script src="./dist/js/jquery-3.7.1.min.js" crossorigin="anonymous"></script>

  <!-- jQuery UI -->
  <script src="./dist/js/jquery-ui.js" crossorigin="anonymous"></script>

  <!-- DataTables JS -->
  <script src="./dist/js/jquery.dataTables.min.js" crossorigin="anonymous"></script>

  <!-- Buttons Extension -->
  <script src="./dist/js/dataTables.buttons.min.js"></script>

  <script src="./dist/js/pdfmake.min.js"></script>
  <script src="./dist/js/vfs_fonts.js"></script>

  <script src="./dist/js/buttons.html5.min.js"></script>
  <script src="./dist/js/buttons.print.min.js"></script>

</head>
<!--end::Head-->
<!--begin::Body-->

<body class="dark-mode layout-fixed sidebar-expand-lg sidebar-open hold-transition sidebar-fixed sidebar-collapse"
        data-layout="<?= auth_e($layoutKey) ?>">

  <!--begin::App Wrapper-->
  <div class="app-wrapper">
    <!-- Navbar atas -->

    <?php
    // ############################################################### NAVBAR TOP ###############################################
    if (!empty($nav)) {
      include $nav;
    }
    ?>

    <!-- Sidebar -->
    <?php
    // ############################################################### SIDEBAR ###############################################
    if (!empty($sidebar)) {
      include $sidebar;
    }
    ?>

    <!--begin::App Main-->
    <main class="app-main">
      <!--begin::App Content Header-->
      <div class="app-content-header">
        <!--begin::Container-->
        <div class="container-fluid">
          <!--begin::Row-->
          <div class="row">
            <div class="col-sm-12" id="addbar">
              <!-- addbar -->
            </div>
            <!-- <div class="col-sm-3">
              <ol class="breadcrumb float-sm-end">
                <li class="breadcrumb-item" style="text-transform: uppercase;"><a href="../byw"><?= @$_SESSION['menu']['group']; ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= @$_SESSION['menu']['title']; ?></li>
              </ol>
            </div> -->
          </div>
          <!--end::Row-->
        </div>
        <!--end::Container-->
      </div>
      <!--end::App Content Header-->
      <!--begin::App Content-->
      <div class="app-content">
        <!--begin::Container-->
        <div class="container-fluid">
          <!--begin::Row-->
          <div class="row">
            <!-- diisi konten -->
                <div id="content-area" class="col-12">
                  <?php app_render_content($mysqli, $content); ?>
                </div>
          </div>
          <!--end::Row-->

          <!-- /.row (main row) -->
        </div>
        <!--end::Container-->
      </div>
      <!--end::App Content-->
    </main>
    <!--end::App Main-->
    <!--begin::Footer-->
    <footer class="app-footer">
      <div class="row justify-content-center align-items-center g-2">
        <div class="col">
          <div class="collapse" id="contentId"></div>

          <!--begin::Copyright-->
          <strong>
            <strong>DIGI 1.0</strong> &copy; <?= date('Y') ?> Digital Dashboard·
            Crafted by <a href="https://github.com/setiyosayogyo" target="_blank" rel="noopener noreferrer" class="text-decoration-none">Setiyo Sayogyo</a>
            <span class="d-none d-sm-inline small text-muted">UI: <a href="https://adminlte.io" target="_blank" rel="noopener noreferrer" class="text-decoration-none">AdminLTE</a></span>
          </strong>
          <!-- All rights reserved. -->
        </div>

        <div class="col">
          <?php if (in_array('ADMINISTRATOR', (array)auth_user('roles'), true)) :  ?>
            <!--begin::To the end-->
            <div class="accordion accordion-flush" id="accordionFlushExample">
              <div class="accordion-item">
                <h2 class="accordion-header" id="flush-headingOne">
                  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                    data-bs-target="#flush-collapseOne" aria-expanded="false" aria-controls="flush-collapseOne">

                  </button>
                </h2>
                <div id="flush-collapseOne" class="accordion-collapse collapse" aria-labelledby="flush-headingOne"
                  data-bs-parent="#accordionFlushExample">
                  <div class="accordion-body">
                    <?php //echo mysqli_get_server_info($mysqli); ?>
                    <pre>
                    <?php print_r($_SESSION); ?>
                    </pre>
                  </div>
                </div>
              </div>
            </div>
            <!--end::To the end-->
          <?php endif; ?>
        </div>
      </div>
      <!--end::Copyright-->
    </footer>
    <!--end::Footer-->
  </div>
  <!--end::App Wrapper-->
  <!--begin::Script-->
  <!--begin::Third Party Plugin(OverlayScrollbars)-->
  <script src="./dist/js/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous"></script>
  <!--end::Third Party Plugin(OverlayScrollbars)--><!--begin::Required Plugin(popperjs for Bootstrap 5)-->
  <script src="./dist/js/popper.min.js" crossorigin="anonymous"></script>
  <!--end::Required Plugin(popperjs for Bootstrap 5)--><!--begin::Required Plugin(Bootstrap 5)-->
  <script src="./dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
  <!--end::Required Plugin(Bootstrap 5)--><!--begin::Required Plugin(AdminLTE)-->
  <script src="./dist/js/adminlte.js"></script>
  <!--end::Required Plugin(AdminLTE)--><!--begin::OverlayScrollbars Configure-->
  <script>
    const SELECTOR_SIDEBAR_WRAPPER = '.sidebar-wrapper';
    const Default = {
      scrollbarTheme: 'os-theme-light',
      scrollbarAutoHide: 'leave',
      scrollbarClickScroll: true,
    };
    document.addEventListener('DOMContentLoaded', function () {
      const sidebarWrapper = document.querySelector(SELECTOR_SIDEBAR_WRAPPER);
      if (sidebarWrapper && OverlayScrollbarsGlobal?.OverlayScrollbars !== undefined) {
        OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
          scrollbars: {
            theme: Default.scrollbarTheme,
            autoHide: Default.scrollbarAutoHide,
            clickScroll: Default.scrollbarClickScroll,
          },
        });
      }
    });
  </script>

  <!-- apexcharts -->
  <script src="./dist/js/apexcharts.min.js" integrity="sha256-+vh8GkaU7C9/wbSLIcwq82tQ2wTf44aOHA8HlBMwRI8="
    crossorigin="anonymous"></script>
  <!-- ChartJS -->

  <script>
  /* ==================================================================
  | NAVIGASI MODUL TANPA REFRESH (AJAX + CSRF)
  | - Client hanya kirim NAMA modul, server yang validasi & pilih file
  | - Layout beda / sesi habis / ditolak → reload penuh
  ================================================================== */
  const APP = { base: '<?= auth_e(AUTH_BASE) ?>', busy: false };

  function appCsrf() { return $('meta[name=csrf]').attr('content'); }

  // Pindahkan #menu_addbar dari konten modul ke #addbar di header
  function appMoveAddbar() {
      const $target = $('#addbar').empty();
      const $src    = $('#content-area').find('#menu_addbar').first();
      if ($src.length) $target.append($src);
  }

  function openPage2(modul, menu, data) {
      if (APP.busy || !modul) return;
      APP.busy = true;
      const $area = $('#content-area').css({ opacity: .5, pointerEvents: 'none' });

      $.ajax({
          url: APP.base,
          method: 'POST',
          dataType: 'html',
          data: {
              app_action: 'load',
              _csrf: appCsrf(),
              modul: String(modul),
              selected_menu: menu || 'i',
              id: (data && data.id) ? String(data.id) : ''
          }
      })
      .done(function (html, status, xhr) {
          const layout = decodeURIComponent(xhr.getResponseHeader('X-Layout') || '');
          if (layout !== String($('body').data('layout'))) {   // navbar/sidebar beda → reload penuh
              window.location.reload();
              return;
          }
          $area.html(html);                                      // inline <script> modul ikut jalan
          appMoveAddbar();

          const t = decodeURIComponent(xhr.getResponseHeader('X-Page-Title') || '');
          if (t) {
              document.title = 'digi | ' + t;
              $('.js-page-title').text(t);        // semua elemen judul ikut update
          }

          $('.js-nav').removeClass('active')
              .filter(function () { return $(this).data('modul') === modul; }).addClass('active');
          window.scrollTo(0, 0);

          window.location.reload();
      })
      .fail(function (xhr) {
          if (xhr.status === 401) { window.location.href = APP.base; return; }
          if (xhr.status === 403) { window.location.reload(); return; }
          if (xhr.status === 500 && xhr.responseText) {      // kartu error dari app_error_card()
              $area.html(xhr.responseText);
              return;
          }
          alert('Gagal memuat modul. Silakan coba lagi.');
      })
      .always(function () {
          APP.busy = false;
          $area.css({ opacity: '', pointerEvents: '' });
      });
  }

  // Menu sidebar & tombol di modul: cukup pakai class js-nav + data-modul / data-menu / data-id
  $(document).on('click', '.js-nav', function (e) {
      e.preventDefault();
      openPage2($(this).data('modul'), $(this).data('menu'), { id: $(this).data('id') });
  });

  // Semua AJAX lain di modul: sesi habis → ke login
  $(document).ajaxError(function (e, xhr) {
      if (xhr.status === 401) window.location.href = APP.base;
  });

  document.addEventListener('DOMContentLoaded', function () {
      appMoveAddbar();
      document.body.classList.add('sidebar-collapse');
      localStorage.removeItem('adminlte.sidebar.collapsed');
  });
  </script>
</body>
<!--end::Body-->

</html>

<script>
  // untuk mematikan sidebar expand
  document.addEventListener("DOMContentLoaded", function () {
    document.body.classList.add("sidebar-collapse");
    localStorage.removeItem("adminlte.sidebar.collapsed");
  });
</script>