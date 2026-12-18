/** Halaman 2.b: moderasi resep (cari, filter status, setujui, tolak, hapus, detail). Data dari database. */
(function (app) {
  'use strict';
  var f = { q: '', s: '' }, all = [], pager;

  function render() {
    var q = f.q.toLowerCase();
    var list = all.filter(function (r) {
      return (!f.s || r.status === f.s) && (!q || (r.title + ' ' + r.author).toLowerCase().indexOf(q) > -1);
    });

    $('#mtable tbody').html(pager.slice(list).map(function (r) {
            // Keputusan setuju/tolak hanya diambil di jendela detail, setelah admin melihat foto dan isi resep.
      var act = '<button class="btn sm' + (r.status === 'pending' ? '' : ' ghost') + '" data-a="lihat" data-id="' + r.id + '">' +
        (r.status === 'pending' ? 'Periksa' : 'Detail') + '</button>';
      act += ' <button class="btn sm ghost" data-a="hapus" data-id="' + r.id + '">Hapus</button>';
      var foto = '<button type="button" class="thumbbtn" data-a="lihat" data-id="' + r.id + '" aria-label="Periksa resep ' + app.esc(r.title) + '">' +
        '<img class="thumb" src="' + app.esc(r.image) + '" alt="Foto resep ' + app.esc(r.title) + '" loading="lazy"></button>';
      return '<tr><td data-l="Foto">' + foto + '</td><td data-l="Judul"><b>' + app.esc(r.title) + '</b></td><td data-l="Pengunggah">' + app.esc(r.author) +
        '</td><td data-l="Kategori">' + app.esc(r.category_name) + '</td><td data-l="Tanggal">' + app.fmtDate(r.created_at) +
        '</td><td data-l="Status">' + app.pill(r.status) + '</td><td data-l="Aksi" class="act">' + act + '</td></tr>';
    }).join(''));
    $('#mempty').prop('hidden', list.length > 0);
    $('#mtable').prop('hidden', list.length === 0);

    $('#mtabs button').each(function () {
      var s = $(this).data('s');
      $(this).find('i').text(s ? all.filter(function (r) { return r.status === s; }).length : all.length);
    });
  }

  function load() {
    return app.api.get('admin/recipes.php').done(function (res) { all = res.recipes; render(); })
      .fail(function (err) { app.toast(err.message, 'bad'); });
  }

  function byId(id) { return all.filter(function (r) { return r.id === id; })[0]; }

  /** Mengirim keputusan moderasi ke server, lalu menyegarkan tabel dan angka dashboard. */
  function send(data, okMsg, type) {
    return app.api.post('admin/recipes.php', data).done(function () {
      app.closeModal(); app.toast(okMsg, type || 'ok');
      load(); app.dash.load();
    }).fail(function (err) { app.toast(err.message, 'bad'); });
  }

  function showDetail(id) {
    app.api.get('recipe.php', { id: id }).done(function (res) {
      var r = res.recipe;
      var html = '<img class="mphoto" src="' + app.esc(r.image) + '" alt="Foto resep ' + app.esc(r.title) + '">' +
        '<h2>' + app.esc(r.title) + '</h2><p class="muted">' + app.esc(r.author) + ' | ' + app.esc(r.category_name) +
        ' | ' + r.cook_time + ' menit | ' + r.servings + ' porsi | ' + app.esc(r.difficulty) + ' | ' + app.fmtDate(r.created_at) + '</p><p>' + app.pill(r.status) + '</p><p>' + app.esc(r.description) + '</p>' +
        '<h3>Bahan</h3><ul>' + r.ingredients.map(function (x) { return '<li>' + app.esc(x.quantity + ' ' + x.name) + '</li>'; }).join('') + '</ul>' +
        '<h3>Langkah</h3><ol>' + r.steps.map(function (x) { return '<li>' + app.esc(x) + '</li>'; }).join('') + '</ol>';
      if (r.status === 'ditolak' && r.rejection_note) {html += '<p class="alert">Alasan penolakan: ' + app.esc(r.rejection_note) + '</p>'; }
      var acts = '';
      if (r.status !== 'disetujui') { acts += '<button class="btn ok" type="button" id="dSetuju">Setujui</button> '; }
      if (r.status !== 'ditolak') { acts += '<button class="btn no" type="button" id="dTolak">Tolak</button>'; }
      if (acts) { html += '<div class="right">' + acts + '</div>'; }
      app.openModal(html);
      // Fokus awal ke judul (bukan tombol), agar Enter tidak tanpa sengaja menyetujui resep.
      $('#mbody h2').attr('tabindex', -1)[0].focus({ preventScroll: true });
      $('#modal .box').scrollTop(0);   // openModal sempat memfokuskan tombol di bawah dan menggulirkan jendela
      $('#dSetuju').on('click', function () { send({ action: 'approve', id: id }, 'Resep "' + r.title + '" disetujui.'); });
      $('#dTolak').on('click', function () { askReject(id); });
    }).fail(function (err) { app.toast(err.message, 'bad'); });
  }

  function askReject(id) {
    var r = byId(id), min = app.config.rules.rejectMin;
    app.openModal('<h2>Tolak resep</h2><p>"' + app.esc(r.title) + '" dari ' + app.esc(r.author) + '</p>' +
      '<div class="fg"><label for="alasan">Alasan penolakan</label><textarea id="alasan" rows="3"></textarea><span class="err" id="eAlasan"></span></div>' +
      '<div class="right"><button class="btn ghost" type="button" id="batal">Batal</button> <button class="btn no" type="button" id="kirimTolak">Tolak resep</button></div>');
    $('#batal').on('click', app.closeModal);
    $('#kirimTolak').on('click', function () {
      var v = app.trim($('#alasan').val());
      if (v.length < min) {
        $('#alasan').addClass('invalid'); $('#eAlasan').text(v ? 'Alasan minimal ' + min + ' karakter.' : 'Alasan wajib diisi.'); return;
      }
      send({ action: 'reject', id: id, note: v }, 'Resep "' + r.title + '" ditolak.', 'bad');
    });
  }

  function askDelete(id) {
    var r = byId(id);
    app.openModal('<h2>Hapus resep?</h2><p>"' + app.esc(r.title) + '" akan dihapus dari database beserta bahan, langkah, ulasan, dan favoritnya. Tidak bisa dikembalikan.</p>' +
      '<div class="right"><button class="btn ghost" type="button" id="batal">Batal</button> <button class="btn no" type="button" id="yaHapus">Hapus resep</button></div>');
    $('#batal').on('click', app.closeModal);
    $('#yaHapus').on('click', function () { send({ action: 'delete', id: id }, 'Resep dihapus.', 'bad'); });
  }

  app.moderasi = {
    init: function () {
      f = { q: '', s: '' };
      pager = app.pager('#mpager', 10, render);
      $('#mq').on('input', function () { f.q = this.value; pager.reset(); render(); });
      $('#mtabs').on('click', 'button', function () {
        f.s = $(this).data('s'); $('#mtabs button').removeClass('on'); $(this).addClass('on'); pager.reset(); render();
      });
      $('#mtable').on('click', 'button', function () {
        var id = +$(this).data('id'), a = $(this).data('a');
        if (a === 'lihat') { showDetail(id); }
        else if (a === 'hapus') { askDelete(id); }
      });
      load();
    }
  };
})(window.DapurAdmin);
