/** Fungsi bantu: escape HTML, format tanggal, modal, dan toast. */
(function (app) {
  'use strict';
  var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
  app.trim = function (s) { return String(s == null ? '' : s).trim(); };
  app.esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return map[c]; }); };
  app.fmtDate = function (iso) {
    return new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
  };
  app.stars = function (n) { return '★'.repeat(n) + '☆'.repeat(5 - n); };
  // Status di database: pending, disetujui, ditolak
  app.statusLabel = { pending: 'Menunggu', disetujui: 'Disetujui', ditolak: 'Ditolak' };
  app.pill = function (s) { return '<span class="pill ' + s + '">' + app.statusLabel[s] + '</span>'; };

    /**
   * Paginasi sisi klien. Pemakaian:
   *   var pager = app.pager('#vpager', 10, render);  // render() dipanggil saat halaman berganti
   *   pager.slice(list)   // di dalam render(): ambil baris untuk halaman aktif (sekaligus menggambar tombol)
   *   pager.reset()       // kembali ke halaman 1 (mis. saat kata kunci atau filter berubah)
   */
  app.pager = function (selector, size, onChange) {
    var $box = $(selector), page = 1, pages = 1;

    function draw(total) {
      if (!total) { $box.empty(); return; }
      var from = (page - 1) * size + 1, to = Math.min(page * size, total);
      var html = '<span class="pinfo">Menampilkan ' + from + '–' + to + ' dari ' + total + '</span>';
      if (pages > 1) {
        html += '<div class="pbtns"><button type="button" data-p="' + (page - 1) + '"' + (page === 1 ? ' disabled' : '') + '>Sebelumnya</button>';
        for (var i = 1; i <= pages; i++) {
          if (i === 1 || i === pages || Math.abs(i - page) <= 1) {
            html += '<button type="button" data-p="' + i + '"' + (i === page ? ' class="on" aria-current="page"' : '') + '>' + i + '</button>';
          } else if (Math.abs(i - page) === 2) {
            html += '<span class="gap">…</span>';
          }
        }
        html += '<button type="button" data-p="' + (page + 1) + '"' + (page === pages ? ' disabled' : '') + '>Berikutnya</button></div>';
      }
      $box.html(html);
    }

    $box.on('click', 'button[data-p]', function () {
      page = +$(this).data('p');
      window.scrollTo(0, 0);
      onChange();
    });

    return {
      slice: function (list) {
        pages = Math.max(1, Math.ceil(list.length / size));
        if (page > pages) { page = pages; }   // mis. setelah menghapus baris terakhir di halaman terakhir
        draw(list.length);
        return list.slice((page - 1) * size, page * size);
      },
      reset: function () { page = 1; }
    };
  };

  /** Avatar bulat: foto profil jika ada, jika tidak lingkaran berwarna berisi huruf awal nama. */
  app.avatar = function (name, url) {
    name = app.trim(name);
    if (url) { return '<img class="av" src="' + app.esc(url) + '" alt="" width="32" height="32" loading="lazy">'; }
    var hue = 0;
    for (var i = 0; i < name.length; i++) { hue = (hue * 31 + name.charCodeAt(i)) % 360; }
    var initial = app.esc((Array.from(name)[0] || '?').toUpperCase());
    return '<span class="av av-i" style="background:hsl(' + hue + ',50%,36%)" aria-hidden="true">' + initial + '</span>';
  };

  var lastFocus = null;
  app.openModal = function (html) {
    lastFocus = document.activeElement;
    $('#mbody').html(html);
    $('#modal').addClass('on');
    $('#mbody').find('textarea,input,button').first().trigger('focus');
  };
  app.closeModal = function () {
    $('#modal').removeClass('on');
    $('#mbody').empty();
    if (lastFocus) { $(lastFocus).trigger('focus'); }
  };
  var toastTimer;
  app.toast = function (msg, type) {
    $('#toast').attr('class', 'on ' + (type || 'ok')).text(msg);
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { $('#toast').removeClass('on'); }, 2800);
  };

  $(function () {
    $('#modal').on('click', function (e) { if (e.target === this) { app.closeModal(); } });
    $('#modal .x').on('click', app.closeModal);
    $(document).on('keydown', function (e) { if (e.key === 'Escape') { app.closeModal(); } });
  });
})(window.DapurAdmin);
