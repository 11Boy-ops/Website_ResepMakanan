/**
 * Fungsi bantu yang dipakai lintas modul: aman-teks, format angka dan tanggal,
 * pencarian kategori, pemecah teks takaran, dan perapi data resep dari API.
 */
(function (app) {
  'use strict';

  /** Mengubah teks menjadi aman untuk disisipkan ke HTML, termasuk di dalam atribut. */
  function escapeHtml(text) {
    var safeText = $('<i>').text(text == null ? '' : text).html();
    return safeText.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  /** Membulatkan maksimal 2 desimal tanpa nol di belakang (1.50 menjadi "1.5"). */
  function formatNumber(value) {
    return String(+value.toFixed(2));
  }

  function formatDate(iso) {
    if (!iso) { return ''; }
    return new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
  }

  /** Resep yang belum punya ulasan punya rating 0, jadi ditampilkan "Baru". */
  function formatRatingLabel(rating) {
    return rating > 0 ? String(rating) : 'Baru';
  }

  function buildStars(rating) {
    var filled = Math.round(rating);
    return '★'.repeat(filled) + '☆'.repeat(5 - filled);
  }

  var STATUS_LABELS = { pending: 'Menunggu persetujuan', disetujui: 'Disetujui', ditolak: 'Ditolak' };

  function formatStatus(status) {
    return STATUS_LABELS[status] || status;
  }

  /* ---------- Takaran ---------- */

  /** Mengubah "2", "2,5", "1/2", atau "1 1/2" menjadi angka. Hasil NaN jika tidak valid. */
  function toNumber(text) {
    return text.split(/\s+/).reduce(function (total, part) {
      if (part.indexOf('/') < 0) { return total + parseFloat(part.replace(',', '.')); }
      var fraction = part.split('/');
      return total + (+fraction[1] ? +fraction[0] / +fraction[1] : NaN);
    }, 0);
  }

  /**
   * Memecah teks takaran dari database menjadi angka dan satuan agar bisa diskalakan
   * oleh kalkulator porsi: "2 sdm" menjadi { quantity: 2, unit: 'sdm' } dan
   * "1 1/2 gelas" menjadi { quantity: 1.5, unit: 'gelas' }. Teks tanpa angka di
   * depan ("secukupnya") atau berupa rentang ("2-3 siung") tidak bisa diskalakan,
   * sehingga quantity bernilai null dan unit berisi teks aslinya.
   */
  function parseQuantity(text) {
    var original = $.trim(text);
    var match = /^(\d+\s+\d+\/\d+|\d+\/\d+|\d+(?:[.,]\d+)?)\s*(.*)$/.exec(original);
    var isRange = match && /^[-–]\s*\d/.test(match[2]);
    var value = match ? toNumber(match[1]) : NaN;

    if (!match || isRange || !(value > 0)) { return { quantity: null, unit: original }; }
    return { quantity: value, unit: match[2] };
  }

  /* ---------- Data resep dari API ---------- */

  /** Mengubah satu resep dari API (snake_case) ke bentuk yang dipakai tampilan (camelCase). */
  function normalizeRecipe(raw) {
    return {
      id: raw.id,
      title: raw.title,
      description: raw.description,
      categoryId: raw.category_id,
      categoryName: raw.category_name,
      image: raw.image,
      cookTime: raw.cook_time,
      difficulty: raw.difficulty,
      servings: raw.servings,
      rating: raw.rating,
      ratingCount: raw.rating_count,
      status: raw.status,
      rejectionNote: raw.rejection_note,
      author: raw.author,
      isOwner: !!raw.is_owner,
      isFavorite: !!raw.is_favorite,
      steps: raw.steps || [],
      reviews: raw.reviews || [],
      ingredients: (raw.ingredients || []).map(function (item) {
        var amount = parseQuantity(item.quantity);
        return { name: item.name, quantity: amount.quantity, unit: amount.unit, text: item.quantity };
      })
    };
  }

    /** Avatar bulat: foto profil jika ada, jika tidak lingkaran berwarna berisi huruf awal nama. */
  function avatarHtml(name, url) {
    name = String(name == null ? '' : name).trim();
    if (url) { return '<img class="av" src="' + escapeHtml(url) + '" alt="" width="40" height="40" loading="lazy">'; }
    var hue = 0;
    for (var i = 0; i < name.length; i++) { hue = (hue * 31 + name.charCodeAt(i)) % 360; }
    var initial = escapeHtml((Array.from(name)[0] || '?').toUpperCase());
    return '<span class="av av-i" style="background:hsl(' + hue + ',50%,36%)" aria-hidden="true">' + initial + '</span>';
  }

  app.utils = {
    escapeHtml: escapeHtml,
    avatarHtml: avatarHtml,
    formatNumber: formatNumber,
    formatDate: formatDate,
    formatRatingLabel: formatRatingLabel,
    formatStatus: formatStatus,
    buildStars: buildStars,
    parseQuantity: parseQuantity,
    normalizeRecipe: normalizeRecipe
  };
})(window.ResepKita);
