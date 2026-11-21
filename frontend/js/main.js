/**
 * Titik masuk aplikasi (item 2.a): memuat kategori dan sesi login dari server, mengatur navigasi
 * berbasis hash (#beranda, #katalog, #unggah, #saya, #favorit, #profil), dan memuat halaman lewat Ajax.
 * Halaman yang wajib login menampilkan ajakan masuk bagi pengunjung.
 */
(function (app) {
  'use strict';

  var config = app.config;
  var filters = app.filters;
  var isReady = false;

  // Fungsi yang dijalankan setelah halaman Ajax selesai dimuat
  var pageInitializers = {
    katalog: function () { app.catalog.init(); },
    unggah: function (param) { app.uploadForm.init(param); },
    saya: function () { app.account.initMyRecipes(); },
    favorit: function () { app.account.initFavorites(); },
    profil: function () { app.account.initProfile(); }
  };

  var $homeSection, $pageContent, $mainMenu, $menuToggle, $hero;
  var searchTimer;

  /** Hash "#unggah/12" menjadi { name: 'unggah', param: '12' }. */
  function parseHash() {
    var parts = (location.hash || '#' + config.defaultPage).slice(1).split('/');
    return {
      name: config.pageTitles[parts[0]] ? parts[0] : config.defaultPage,
      param: parts[1] || ''
    };
  }

  function updateNavigation(pageName) {
    $mainMenu.find('a').removeClass('on').filter('[href="#' + pageName + '"]').addClass('on');
    $('#umBtn').toggleClass('on', !!config.protectedPages[pageName] && pageName !== 'unggah');
    $mainMenu.removeClass('open');
    $menuToggle.attr('aria-expanded', false);
  }

  function updateHero(pageName) {
    $('#judul').text(config.pageTitles[pageName]);
    $hero.toggleClass('mini', pageName !== config.defaultPage);
    $('#cariHero').toggle(config.pagesWithoutSearch.indexOf(pageName) < 0);
  }

  function showHome() {
    $pageContent.prop('hidden', true).empty();
    $homeSection.prop('hidden', false);
  }

  /** Pengunjung yang membuka halaman khusus anggota diminta masuk; setelah login halaman dimuat ulang. */
  function showLoginGate(pageName) {
    $homeSection.prop('hidden', true);
    $pageContent.prop('hidden', false).html(
      '<section class="formbox gate"><h2>Masuk dulu ya</h2>' +
      '<p class="muted">' + config.protectedPages[pageName] + ' Kamu tetap bisa melihat dan mencari resep tanpa akun.</p>' +
      '<button type="button" id="gateLogin" class="btn">Masuk / Daftar</button></section>');
    app.auth.openModal('login', config.protectedPages[pageName], showPage);
  }

  /** Teknik Ajax: memuat pages/<nama>.html ke dalam layout utama. */
  function loadPageWithAjax(pageName, param) {
    $homeSection.prop('hidden', true);
    $pageContent.prop('hidden', false).html('<p class="load">Memuat halaman...</p>')
      .load(config.pagesPath + pageName + '.html', function (response, status) {
        if (status === 'error') {
          $pageContent.html('<p class="load">Halaman gagal dimuat. Buka situs lewat server (lihat README).</p>');
          return;
        }
        pageInitializers[pageName](param);
      });
  }

  function showPage() {
    var page = parseHash();
    updateNavigation(page.name);
    updateHero(page.name);
    window.scrollTo(0, 0);

    if (page.name === config.defaultPage) { showHome(); }
    else if (config.protectedPages[page.name] && !app.user) { showLoginGate(page.name); }
    else { loadPageWithAjax(page.name, page.param); }
  }

  function renderFeaturedRecipes() {
    app.api.get('recipes.php', { sort: 'popular', limit: config.featuredRecipeCount })
      .done(function (response) {
        $('#feat').html(response.recipes.map(app.utils.normalizeRecipe).map(app.catalog.renderCard).join(''));
      })
      .fail(function (error) { $('#feat').html('<p class="load">' + app.utils.escapeHtml(error.message) + '</p>'); });
  }

  /** Kategori dan status login dimuat dari server sebelum halaman pertama ditampilkan. */
  function start() {
    app.api.get('categories.php')
      .done(function (response) {
        app.data.categories = response.categories;
        // Gagal membaca sesi dianggap pengunjung biasa
        app.auth.loadSession().always(function () {
          isReady = true;
          app.auth.renderHeader();
          renderFeaturedRecipes();
          showPage();
        });
      })
      .fail(function (error) {
        app.auth.renderHeader();
        $homeSection.prop('hidden', false)
          .html('<p class="load">' + app.utils.escapeHtml(error.message) + '</p>');
      });
  }

  function bindEvents() {
    $(window).on('hashchange', function () { if (isReady) { showPage(); } });

    $menuToggle.on('click', function () {
      var isOpen = $mainMenu.toggleClass('open').hasClass('open');
      $(this).attr('aria-expanded', isOpen);
    });

    // Pencarian di hero: langsung mencari jika katalog sedang terbuka
    $('#cariHero').on('submit', function (event) {
      event.preventDefault();
      filters.keyword = $('#q').val();
      if (location.hash === '#katalog') { app.catalog.load(); } else { location.hash = '#katalog'; }
    });

    // Mengetik: tunggu sebentar agar server tidak dibanjiri permintaan di setiap ketukan
    $('#q').on('input', function () {
      filters.keyword = this.value;
      clearTimeout(searchTimer);
      searchTimer = setTimeout(app.catalog.load, config.searchDelayMs);
    });
  }

  $(function () {
    $homeSection = $('#home');
    $pageContent = $('#konten');
    $mainMenu = $('#menu');
    $menuToggle = $('#burger');
    $hero = $('.hero');

    bindEvents();
    start();
  });

  app.router = { refresh: showPage };
})(window.ResepKita);
