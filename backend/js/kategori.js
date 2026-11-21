/** Halaman 2.c: form kelola kategori dengan validasi jQuery, lalu disimpan ke database. */
(function (app) {
  'use strict';
  var r = app.config.rules, cats = [];

  function color(id) { return app.config.colors[id % app.config.colors.length]; }

  function renderTable() {
    $('#ktable tbody').html(cats.map(function (c) {
      return '<tr><td data-l="Kategori"><span class="dot" style="background:' + color(c.id) + '"></span><b>' + app.esc(c.name) + '</b></td><td data-l="Deskripsi">' + app.esc(c.description) +
        '</td><td data-l="Resep">' + c.recipe_count + '</td><td data-l="Aksi" class="act"><button class="btn sm ghost" data-a="ubah" data-id="' + c.id +
        '">Ubah</button> <button class="btn sm ghost" data-a="hapus" data-id="' + c.id + '">Hapus</button></td></tr>';
    }).join(''));
  }

  function load() {
    return app.api.get('admin/categories.php').done(function (res) { cats = res.categories; renderTable(); })
      .fail(function (err) { app.toast(err.message, 'bad'); });
  }

  function field(sel, err, msg) {
    $(sel).toggleClass('invalid', !!msg); $(err).text(msg || ''); return !msg;
  }

  function validate() {
    var id = +$('#kId').val() || 0, nama = app.trim($('#kNama').val()), desk = app.trim($('#kDesk').val());
    var eNama = '';
    if (!nama) { eNama = 'Nama kategori wajib diisi.'; }
    else if (nama.length < r.catNameMin) { eNama = 'Nama minimal ' + r.catNameMin + ' karakter.'; }
    else if (nama.length > r.catNameMax) { eNama = 'Nama maksimal ' + r.catNameMax + ' karakter.'; }
    else if (!/^[A-Za-z\s&-]+$/.test(nama)) { eNama = 'Nama hanya boleh berisi huruf, spasi, & dan -.'; }
    else if (cats.some(function (c) { return c.id !== id && c.name.toLowerCase() === nama.toLowerCase(); })) { eNama = 'Kategori "' + nama + '" sudah ada.'; }
    var eDesk = '';
    if (!desk) { eDesk = 'Deskripsi wajib diisi.'; }
    else if (desk.length < r.catDescMin) { eDesk = 'Deskripsi minimal ' + r.catDescMin + ' karakter (sekarang ' + desk.length + ').'; }
    else if (desk.length > r.catDescMax) { eDesk = 'Deskripsi maksimal ' + r.catDescMax + ' karakter.'; }
    var a = field('#kNama', '#eNama', eNama), b = field('#kDesk', '#eDesk', eDesk);
    return a && b;
  }

  function resetForm() {
    $('#formKat')[0].reset(); $('#kId').val('');
    $('#kJudul').text('Tambah kategori'); $('#kSimpan').text('Simpan kategori'); $('#kBatal').prop('hidden', true);
    $('#kNama, #kDesk').removeClass('invalid'); $('.err').text('');
  }

  app.kategori = {
    init: function () {
      load();
      $('#kNama, #kDesk').on('blur', function () { if (app.trim(this.value)) { validate(); } });

      $('#formKat').on('submit', function (e) {
        e.preventDefault();
        if (!validate()) { $('.invalid').first().trigger('focus'); return; }
        var id = +$('#kId').val() || 0, nama = app.trim($('#kNama').val());
        var $btn = $('#kSimpan').prop('disabled', true);
        app.api.post('admin/categories.php', { action: 'save', id: id, name: nama, description: app.trim($('#kDesk').val()) })
          .done(function () {
            app.toast('Kategori "' + nama + '" ' + (id ? 'diperbarui.' : 'ditambahkan.'));
            resetForm(); load();
          })
          .fail(function (err) {   // galat dari server (mis. nama ganda) tampil di field yang sama
            var e = err.errors || {};
            if (e.name) { field('#kNama', '#eNama', e.name); }
            if (e.description) { field('#kDesk', '#eDesk', e.description); }
            if (!e.name && !e.description) { app.toast(err.message, 'bad'); }
          })
          .always(function () { $btn.prop('disabled', false); });
      });

      $('#kBatal').on('click', resetForm);

      $('#ktable').on('click', 'button', function () {
        var id = +$(this).data('id'), c = cats.filter(function (x) { return x.id === id; })[0];
        if ($(this).data('a') === 'ubah') {
          resetForm();
          $('#kId').val(c.id); $('#kNama').val(c.name); $('#kDesk').val(c.description);
          $('#kJudul').text('Ubah kategori'); $('#kSimpan').text('Simpan perubahan'); $('#kBatal').prop('hidden', false);
          $('#kNama').trigger('focus');
        } else {
          if (c.recipe_count > 0) { app.toast('Kategori "' + c.name + '" masih dipakai ' + c.recipe_count + ' resep, pindahkan dulu.', 'bad'); return; }
          app.openModal('<h2>Hapus kategori?</h2><p>Kategori "' + app.esc(c.name) + '" akan dihapus.</p><div class="right"><button class="btn ghost" type="button" id="batal">Batal</button> <button class="btn no" type="button" id="yaHapus">Hapus kategori</button></div>');
          $('#batal').on('click', app.closeModal);
          $('#yaHapus').on('click', function () {
            app.api.post('admin/categories.php', { action: 'delete', id: id })
              .done(function () { app.closeModal(); resetForm(); load(); app.toast('Kategori dihapus.', 'bad'); })
              .fail(function (err) { app.closeModal(); app.toast(err.message, 'bad'); });
          });
        }
      });
    }
  };
})(window.DapurAdmin);
