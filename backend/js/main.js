/**
 * Titik masuk (item 2.a): cek sesi admin ke server, login, layout dashboard, navigasi hash
 * (#dashboard, #moderasi, #kategori, #pengguna, #ulasan), dan pemuatan halaman konten lewat Ajax ($.load).
 */
(function (app) {
  'use strict';
  $.ajaxSetup({ cache: false });   // halaman pages/*.html dan data API selalu diambil ulang, tidak dari cache browser
  var cfg = app.config;
  var loginTitle = document.title;   // judul asli halaman, dipakai lagi saat kembali ke form login
  var initPage = {
    moderasi: function () { app.moderasi.init(); },
    kategori: function () { app.kategori.init(); },
    pengguna: function () { app.pengguna.init(); },
    ulasan: function () { app.ulasan.init(); }
  };

  function pageName() {
    var n = (location.hash || '#' + cfg.defaultPage).slice(1);
    return cfg.titles[n] ? n : cfg.defaultPage;
  }

  function closeSide() { $('#side').removeClass('open'); $('#scrim').removeClass('on'); $('#burger').attr('aria-expanded', false); }

  function showPage() {
    var n = pageName();
    $('#nav a').removeClass('on').filter('[href="#' + n + '"]').addClass('on');
    $('#judul').text(cfg.titles[n]);
    document.title = cfg.titles[n] + ' - Dapur Admin';
    closeSide(); window.scrollTo(0, 0);
    if (n === cfg.defaultPage) {
      $('#konten').prop('hidden', true).empty(); $('#dash').prop('hidden', false); app.dash.load();
      return;
    }
    $('#dash').prop('hidden', true);
    // Teknik Ajax: memuat pages/<nama>.html ke area konten tanpa memuat ulang sidebar.
    $('#konten').prop('hidden', false).html('<p class="empty">Memuat halaman...</p>').load(cfg.pagesPath + n + '.html', function (res, status) {
      if (status === 'error') { $('#konten').html('<p class="empty">Halaman gagal dimuat. Buka panel lewat server (lihat README).</p>'); return; }
      initPage[n]();
    });
  }

  function enter() {
    $('#login').prop('hidden', true); $('#app').prop('hidden', false);
    $('#who').text('Admin: ' + app.user.full_name);
    app.dash.load(); showPage();
  }

  function leave(message) {
    app.user = null;
    document.title = loginTitle;
    $('#app').prop('hidden', true); $('#login').prop('hidden', false);
    app.auth.showError(message || '');
    $('#user').trigger('focus');
  }

  // Dipanggil api.js bila server menolak sesi (habis, atau bukan admin lagi)
  app.onSessionEnd = function () { if (app.user) { leave('Sesi berakhir. Silakan masuk lagi.'); } };

  $(function () {
    app.auth.init(enter);
    $(window).on('hashchange', function () { if (app.user) { showPage(); } });
    // Keluar: kembali ke website umum (login umum ada di sana), bukan ke form login admin.
    // replace() agar tombol Kembali di browser tidak membuka lagi halaman panel yang sudah tidak berlaku.
    $('#logout').on('click', function () {
      app.auth.logout()
        .done(function () { app.user = null; location.replace(cfg.siteUrl); })
        .fail(function (err) { app.toast('Gagal keluar: ' + err.message, 'bad'); });
    });
    $('#burger').on('click', function () {
      var open = $('#side').toggleClass('open').hasClass('open');
      $('#scrim').toggleClass('on', open); $(this).attr('aria-expanded', open);
    });
    $('#scrim').on('click', closeSide);

    app.auth.check().done(function (res) {
      if (res.user && res.user.role === 'admin') { app.user = res.user; enter(); return; }
      $('#login').prop('hidden', false);
      if (res.user) { app.auth.showError('Akun yang sedang masuk bukan admin. Masuk dengan akun admin untuk membuka panel ini.'); }
    }).fail(function (err) {
      $('#login').prop('hidden', false); app.auth.showError(err.message);
    });
  });
})(window.DapurAdmin);