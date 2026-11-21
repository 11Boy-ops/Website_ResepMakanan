/**
 * Pembungkus Ajax ke API PHP (folder backend/api/). Semua fungsi mengembalikan promise jQuery:
 * .done(function (hasil) {...}) berisi JSON sukses, .fail(function (galat) {...}) berisi
 * { status, message, errors } dengan errors berupa pesan per field.
 */
(function (app) {
  'use strict';

  var CONNECTION_MESSAGE = 'Server tidak merespons. Pastikan Apache dan MySQL menyala dan situs dibuka lewat http://localhost/ (lihat README).';

  function request(method, endpoint, data, isForm) {
    var options = { url: app.config.apiBase + endpoint, method: method, dataType: 'json' };

    if (method === 'GET') {
      options.data = data;
    } else if (isForm) {
      options.data = data;           // FormData (ada file foto)
      options.processData = false;
      options.contentType = false;
    } else {
      options.data = JSON.stringify(data || {});
      options.contentType = 'application/json';
    }

    var result = $.Deferred();
    $.ajax(options)
      .done(function (response) { result.resolve(response); })
      .fail(function (xhr) {
        var error = xhr.responseJSON || { message: CONNECTION_MESSAGE, errors: {} };
        error.status = xhr.status;
        // Sesi habis atau belum login: tampilan ikut dianggap keluar
        if (xhr.status === 401 && app.auth) { app.auth.markLoggedOut(); }
        result.reject(error);
      });
    return result.promise();
  }

  app.api = {
    get: function (endpoint, params) { return request('GET', endpoint, params); },
    post: function (endpoint, data) { return request('POST', endpoint, data); },
    upload: function (endpoint, formData) { return request('POST', endpoint, formData, true); }
  };
})(window.ResepKita);
