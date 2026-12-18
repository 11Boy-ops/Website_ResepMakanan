/** Halaman kelola pengguna: daftar akun, ubah peran (admin/anggota), dan hapus akun. */
(function (app) {
  'use strict';
  var users = [], me = 0, pager;
  var roleLabel = { admin: 'Admin', member: 'Anggota' };

  function render() {
    $('#utable tbody').html(pager.slice(users).map(function (u) {
      var act = u.id === me ? '<span class="muted">Akun Anda</span>' :
        '<button class="btn sm ghost" data-a="role" data-id="' + u.id + '">' + (u.role === 'admin' ? 'Jadikan anggota' : 'Jadikan admin') + '</button> ' +
        '<button class="btn sm ghost" data-a="hapus" data-id="' + u.id + '">Hapus</button>';
            var av = app.avatar(u.full_name, u.avatar);
      if (u.avatar) { av = '<button type="button" class="thumbbtn" data-a="foto" data-id="' + u.id + '" aria-label="Lihat foto profil ' + app.esc(u.full_name) + '">' + av + '</button>'; }
      return '<tr><td data-l="Nama"><span class="ucell">' + av + '<b>' + app.esc(u.full_name) + '</b></span></td><td data-l="Username">' + app.esc(u.username) +
        '</td><td data-l="Email">' + app.esc(u.email) + '</td><td data-l="Peran"><span class="pill ' + u.role + '">' + roleLabel[u.role] +
        '</span></td><td data-l="Resep">' + u.recipe_count + '</td><td data-l="Bergabung">' + app.fmtDate(u.created_at) +
        '</td><td data-l="Aksi" class="act">' + act + '</td></tr>';
    }).join(''));
  }

  function load() {
    return app.api.get('admin/users.php').done(function (res) { users = res.users; me = res.me; render(); })
      .fail(function (err) { app.toast(err.message, 'bad'); });
  }

  function send(data, msg, type) {
    app.api.post('admin/users.php', data)
      .done(function () { app.closeModal(); app.toast(msg, type || 'ok'); load(); app.dash.load(); })
      .fail(function (err) { app.closeModal(); app.toast(err.message, 'bad'); });
  }

  app.pengguna = {
    init: function () {
      pager = app.pager('#upager', 10, render);
      load();
      $('#utable').on('click', 'button', function () {
        var id = +$(this).data('id'), u = users.filter(function (x) { return x.id === id; })[0];
                if ($(this).data('a') === 'foto') {
          app.openModal('<h2>' + app.esc(u.full_name) + '</h2><img class="mphoto" src="' + app.esc(u.avatar) + '" alt="Foto profil ' + app.esc(u.full_name) + '">');
          $('#mbody h2').attr('tabindex', -1)[0].focus({ preventScroll: true });
        } else if ($(this).data('a') === 'role') {
          var to = u.role === 'admin' ? 'member' : 'admin';
          send({ action: 'set_role', id: id, role: to }, '"' + u.full_name + '" sekarang ' + roleLabel[to].toLowerCase() + '.');
        } else {
          app.openModal('<h2>Hapus pengguna?</h2><p>Akun "' + app.esc(u.full_name) + '" (' + app.esc(u.username) + ') akan dihapus beserta ' + u.recipe_count +
            ' resep, ulasan, dan favoritnya. Tidak bisa dikembalikan.</p><div class="right"><button class="btn ghost" type="button" id="batal">Batal</button> <button class="btn no" type="button" id="yaHapus">Hapus pengguna</button></div>');
          $('#batal').on('click', app.closeModal);
          $('#yaHapus').on('click', function () { send({ action: 'delete', id: id }, 'Pengguna dihapus.', 'bad'); });
        }
      });
    }
  };
})(window.DapurAdmin);
