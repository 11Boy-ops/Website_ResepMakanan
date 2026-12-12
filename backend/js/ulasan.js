/** Halaman kelola ulasan: melihat semua ulasan dan menghapus yang tidak pantas. */
(function (app) {
  'use strict';
  var reviews = [], q = '', pager;

  function render() {
    var list = reviews.filter(function (v) {
      return !q || (v.recipe_title + ' ' + v.author + ' ' + (v.comment || '')).toLowerCase().indexOf(q) > -1;
    });
    $('#vtable tbody').html(pager.slice(list).map(function (v) {
      return '<tr><td data-l="Resep"><b>' + app.esc(v.recipe_title) + '</b></td><td data-l="Pengguna"><span class="ucell">' + app.avatar(v.author, v.avatar) + app.esc(v.author) + '</span>' +
        '</td><td data-l="Rating"><span class="star">' + app.stars(v.rating) + '</span></td><td data-l="Ulasan">' + (v.comment ? app.esc(v.comment) : '<span class="muted">(tanpa komentar)</span>') +
        '</td><td data-l="Tanggal">' + app.fmtDate(v.created_at) + '</td><td data-l="Aksi" class="act"><button class="btn sm ghost" data-id="' + v.id + '">Hapus</button></td></tr>';
    }).join(''));
    $('#vempty').prop('hidden', list.length > 0);
    $('#vtable').prop('hidden', list.length === 0);
  }

  function load() {
    return app.api.get('admin/reviews.php').done(function (res) { reviews = res.reviews; render(); })
      .fail(function (err) { app.toast(err.message, 'bad'); });
  }

  app.ulasan = {
    init: function () {
      q = '';
      pager = app.pager('#vpager', 10, render);
      load();
      $('#vq').on('input', function () { q = this.value.toLowerCase(); pager.reset(); render(); });
      $('#vtable').on('click', 'button', function () {
        var id = +$(this).data('id'), v = reviews.filter(function (x) { return x.id === id; })[0];
        app.openModal('<h2>Hapus ulasan?</h2><p>Ulasan ' + app.esc(v.author) + ' pada "' + app.esc(v.recipe_title) + '" akan dihapus dan rating resep dihitung ulang.</p>' +
          '<div class="right"><button class="btn ghost" type="button" id="batal">Batal</button> <button class="btn no" type="button" id="yaHapus">Hapus ulasan</button></div>');
        $('#batal').on('click', app.closeModal);
        $('#yaHapus').on('click', function () {
          app.api.post('admin/reviews.php', { action: 'delete', id: id })
            .done(function () { app.closeModal(); app.toast('Ulasan dihapus.', 'bad'); load(); })
            .fail(function (err) { app.closeModal(); app.toast(err.message, 'bad'); });
        });
      });
    }
  };
})(window.DapurAdmin);
