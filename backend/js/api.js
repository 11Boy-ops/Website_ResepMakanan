/** Pembungkus Ajax ke API PHP. Mengembalikan promise: .done(hasil), .fail({status, message, errors}). */
(function (app) {
  'use strict';
  var NO_SERVER = 'Server tidak merespons. Pastikan Apache dan MySQL menyala dan panel dibuka lewat http://localhost/ (lihat README).';

  function request(method, endpoint, data) {
    var opts = { url: app.config.apiBase + endpoint, method: method, dataType: 'json' };
    if (method === 'GET') { opts.data = data; }
    else { opts.data = JSON.stringify(data || {}); opts.contentType = 'application/json'; }

    var d = $.Deferred();
    $.ajax(opts).done(function (res) { d.resolve(res); }).fail(function (xhr) {
      var err = xhr.responseJSON || { message: NO_SERVER, errors: {} };
      err.status = xhr.status;
      // Sesi habis atau hak admin dicabut: kembali ke halaman masuk
      if ((xhr.status === 401 || (xhr.status === 403 && /^Hanya admin/.test(err.message))) && app.onSessionEnd) { app.onSessionEnd(); }
      d.reject(err);
    });
    return d.promise();
  }

  app.api = {
    get: function (endpoint, params) { return request('GET', endpoint, params); },
    post: function (endpoint, data) { return request('POST', endpoint, data); }
  };
})(window.DapurAdmin);
