/**
 * Login, pendaftaran, dan keluar. Tombol "Masuk" di header membuka jendela login;
 * setelah masuk tombol berganti menu pengguna. Admin langsung diarahkan ke panel admin.
 * Pengunjung tanpa login tetap bisa melihat dan mencari resep.
 */
(function (app) {
  'use strict';

  var utils = app.utils;
  var rules = app.config.validation;
  var $modal, $authBox;
  var afterLogin = null;   // fungsi yang dijalankan setelah login berhasil (mis. menyimpan favorit)

  /* ---------- Sesi ---------- */

  function loadSession() {
    return app.api.get('auth.php', { action: 'me' }).done(function (response) {
      app.user = response.user;
    });
  }

  function markLoggedOut() {
    if (!app.user) { return; }
    app.user = null;
    renderHeader();
  }

  function isLoggedIn() {
    return !!app.user;
  }

  /* ---------- Header ---------- */

  function renderHeader() {
    if (!app.user) {
      $authBox.html('<button type="button" id="btnLogin" class="btn sm">Masuk</button>');
      return;
    }
    var adminLink = app.user.role === 'admin'
      ? '<a href="' + utils.escapeHtml(app.config.adminUrl) + '">Panel Admin</a>' : '';
    $authBox.html(
      '<div class="um">' +
        '<button type="button" id="umBtn" class="btn ghost sm" aria-expanded="false" aria-haspopup="true">👤 ' +
          utils.escapeHtml(app.user.full_name) + ' ▾</button>' +
        '<div id="umList" class="umlist" hidden>' +
          '<a href="#saya">Resep Saya</a>' +
          '<a href="#favorit">Favorit</a>' +
          '<a href="#profil">Profil</a>' + adminLink +
          '<button type="button" id="btnLogout">Keluar</button>' +
        '</div>' +
      '</div>');
  }

  function closeUserMenu() {
    $('#umList').prop('hidden', true);
    $('#umBtn').attr('aria-expanded', false);
  }

  /* ---------- Jendela login / daftar ---------- */

  function clearErrors($form) {
    $form.find('.invalid').removeClass('invalid');
    $form.find('.err').text('');
    $('#authNote').prop('hidden', true);
  }

  function markInvalid($field, message) {
    $field.addClass('invalid').closest('.fg').find('.err').first().text(message);
    return false;
  }

  function showTab(tab) {
    $('.authtab').removeClass('on').filter('[data-t="' + tab + '"]').addClass('on');
    $('#formLogin').prop('hidden', tab !== 'login');
    $('#formRegister').prop('hidden', tab !== 'register');
    clearErrors($('#formLogin'));
    clearErrors($('#formRegister'));
  }

  function showNote(text, type) {
    $('#authNote').attr('class', 'note ' + (type || 'bad')).text(text).prop('hidden', false);
  }

  /** Membuka jendela login. message: alasan login (opsional), callback: dijalankan setelah berhasil. */
  function openModal(tab, message, callback) {
    afterLogin = callback || null;
    showTab(tab || 'login');
    if (message) { showNote(message, 'info'); }
    $modal.addClass('on');
    $('body').css('overflow', 'hidden');
    $modal.find('form:not([hidden]) input').first().focus();
  }

  function closeModal() {
    $modal.removeClass('on');
    if (!$('#modal').hasClass('on')) { $('body').css('overflow', ''); }
    afterLogin = null;
  }

  /** Menjalankan aksi yang butuh login: langsung jika sudah masuk, jika belum membuka jendela login. */
  function requireLogin(message, callback) {
    if (app.user) { callback(); } else { openModal('login', message, callback); }
  }

  /** Dipanggil setelah login atau daftar berhasil. */
  function finishLogin(user) {
    app.user = user;
    if (user.role === 'admin') {          // sesuai flowchart: admin menuju dashboard admin
      location.href = app.config.adminUrl;
      return;
    }
    var callback = afterLogin;
    closeModal();
    renderHeader();
    if (callback) { callback(); }
  }

  /* ---------- Validasi ---------- */

  function validateLogin() {
    var $form = $('#formLogin');
    clearErrors($form);
    var $user = $form.find('[name="username"]'), $pass = $form.find('[name="password"]');
    var results = [
      !!$.trim($user.val()) || markInvalid($user, 'Username atau email wajib diisi.'),
      !!$pass.val() || markInvalid($pass, 'Kata sandi wajib diisi.')
    ];
    return results.every(Boolean);
  }

  function validateRegister() {
    var $form = $('#formRegister');
    clearErrors($form);
    function field(name) { return $form.find('[name="' + name + '"]'); }
    var results = [
      $.trim(field('full_name').val()).length >= 3 || markInvalid(field('full_name'), 'Nama lengkap minimal 3 karakter.'),
      rules.usernamePattern.test($.trim(field('username').val())) || markInvalid(field('username'), 'Username 4-30 karakter: huruf, angka, atau garis bawah.'),
      rules.emailPattern.test($.trim(field('email').val())) || markInvalid(field('email'), 'Format email tidak valid.'),
      field('password').val().length >= rules.passwordMinLength || markInvalid(field('password'), 'Kata sandi minimal ' + rules.passwordMinLength + ' karakter.'),
      field('password2').val() === field('password').val() || markInvalid(field('password2'), 'Konfirmasi kata sandi tidak sama.')
    ];
    return results.every(Boolean);
  }

  /** Menampilkan galat dari server: pesan per field jika ada, selain itu pesan umum. */
  function showServerError($form, error) {
    var hasFieldError = false;
    $.each(error.errors || {}, function (name, message) {
      var $field = $form.find('[name="' + name + '"]');
      if ($field.length) { markInvalid($field, message); hasFieldError = true; }
    });
    if (!hasFieldError) { showNote(error.message); }
  }

  function submitForm($form, endpoint) {
    var $button = $form.find('button[type="submit"]').prop('disabled', true);
    var data = {};
    $.each($form.serializeArray(), function (i, item) { data[item.name] = item.value; });

    app.api.post(endpoint, data)
      .done(function (response) { finishLogin(response.user); })
      .fail(function (error) { showServerError($form, error); })
      .always(function () { $button.prop('disabled', false); });
  }

  function logout() {
    app.api.post('auth.php?action=logout').always(function () {
      app.user = null;
      renderHeader();
      if (app.config.protectedPages[location.hash.slice(1).split('/')[0]]) { location.hash = '#beranda'; }
    });
  }

  /* ---------- Event ---------- */

  $(function () {
    $modal = $('#authModal');
    $authBox = $('#authbox');

    $(document).on('click', '#btnLogin', function () { openModal('login'); });
    $(document).on('click', '#gateLogin', function () { openModal('login', app.config.protectedPages[location.hash.slice(1).split('/')[0]], app.router.refresh); });
    $(document).on('click', '#btnLogout', logout);

    $(document).on('click', '#umBtn', function (event) {
      event.stopPropagation();
      var $list = $('#umList');
      var willOpen = $list.prop('hidden');
      $list.prop('hidden', !willOpen);
      $(this).attr('aria-expanded', willOpen);
    });
    $(document).on('click', function (event) {
      if (!$(event.target).closest('.um').length) { closeUserMenu(); }
    });
    $(document).on('click', '#umList a', closeUserMenu);

    $('.authtab').on('click', function () { showTab($(this).data('t')); });
    $('#formLogin').on('submit', function (event) {
      event.preventDefault();
      if (validateLogin()) { submitForm($(this), 'auth.php?action=login'); }
    });
    $('#formRegister').on('submit', function (event) {
      event.preventDefault();
      if (validateRegister()) { submitForm($(this), 'auth.php?action=register'); }
    });

    $modal.on('click', function (event) {
      if (event.target === this || $(event.target).hasClass('x')) { closeModal(); }
    });
    $(document).on('keydown', function (event) {
      if (event.key === 'Escape') {
        if ($modal.hasClass('on')) { closeModal(); event.preventDefault(); }   // preventDefault: tanda bagi modal resep agar tidak ikut tertutup
        closeUserMenu();
      }
    });
  });

  app.auth = {
    loadSession: loadSession,
    renderHeader: renderHeader,
    markLoggedOut: markLoggedOut,
    isLoggedIn: isLoggedIn,
    requireLogin: requireLogin,
    openModal: openModal
  };
})(window.ResepKita);
