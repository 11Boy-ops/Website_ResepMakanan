/** Ringkasan di halaman Dashboard (2.a). load() mengambil angka terbaru dari database. */
(function (app) {
  'use strict';
  app.dash = {
    load: function () {
      return app.api.get('admin/stats.php').done(function (res) {
        var n = res.counts, t = n.total || 1;
        $('#sTotal').text(n.total); $('#sWait').text(n.pending); $('#sOk').text(n.disetujui); $('#sNo').text(n.ditolak); $('#sUsers').text(res.users);
        $('#bWait').css('width', (n.pending / t * 100) + '%');
        $('#bOk').css('width', (n.disetujui / t * 100) + '%');
        $('#bNo').css('width', (n.ditolak / t * 100) + '%');
        $('#barTxt').text(n.pending + ' menunggu, ' + n.disetujui + ' disetujui, ' + n.ditolak + ' ditolak dari ' + n.total + ' resep.');
        $('#badge').text(n.pending).prop('hidden', n.pending === 0);

        $('#recent').html(res.latest.length ? res.latest.map(function (r) {
          return '<li><div><b>' + app.esc(r.title) + '</b><small>' + app.esc(r.author) + ', ' + app.fmtDate(r.created_at) + '</small></div>' + app.pill(r.status) + '</li>';
        }).join('') : '<li class="muted">Belum ada resep yang masuk.</li>');
      });
    }
  };
})(window.DapurAdmin);
