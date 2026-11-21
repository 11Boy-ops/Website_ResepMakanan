/** Login admin dengan validasi jQuery. Autentikasi dilakukan server (PHP session); hanya role admin yang boleh masuk. */
(function (app) {
  'use strict';
  var r = app.config.rules;

  app.auth = {
    /** Mengembalikan promise berisi pengguna yang sedang login (atau null). */
    check: function () {
      return app.api.get('auth.php', { action: 'me' });
    },
    logout: function () {
      return app.api.post('auth.php?action=logout');
    },
    showError: function (msg) {
      $('#loginErr').text(msg).prop('hidden', !msg);
    },
    init: function (onSuccess) {
      function check() {
        var u = app.trim($('#user').val()), p = $('#pass').val(), ok = true;
        $('#eUser, #ePass').text(''); $('#loginErr').prop('hidden', true);
        $('#user, #pass').removeClass('invalid');
        if (!u) { $('#eUser').text('Username wajib diisi.'); ok = false; }
        else if (u.length < r.userMin) { $('#eUser').text('Username minimal ' + r.userMin + ' karakter.'); ok = false; }
        if (!p) { $('#ePass').text('Kata sandi wajib diisi.'); ok = false; }
        else if (p.length < r.passMin) { $('#ePass').text('Kata sandi minimal ' + r.passMin + ' karakter.'); ok = false; }
        if ($('#eUser').text()) { $('#user').addClass('invalid'); }
        if ($('#ePass').text()) { $('#pass').addClass('invalid'); }
        return ok;
      }
      $('#formLogin').on('submit', function (e) {
        e.preventDefault();
        if (!check()) { return; }
        var $btn = $(this).find('button[type=submit]').prop('disabled', true);
        app.api.post('auth.php?action=login', { username: app.trim($('#user').val()), password: $('#pass').val() })
          .done(function (res) {
            if (!res.is_admin) {   // akun anggota biasa tidak boleh masuk panel admin
              app.auth.logout();
              app.auth.showError('Akun ini bukan admin. Gunakan akun admin untuk masuk ke panel ini.');
              return;
            }
            app.user = res.user;
            $('#pass').val('');
            onSuccess();
          })
          .fail(function (err) { app.auth.showError(err.message); })
          .always(function () { $btn.prop('disabled', false); });
      });
    }
  };
})(window.DapurAdmin);
