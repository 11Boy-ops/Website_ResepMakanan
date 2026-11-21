/**
 * Halaman Katalog Resep (item 2.b): kartu resep, pencarian, filter, dan urutan.
 * Pencarian dan penyaringan dikerjakan database lewat api/recipes.php.
 * Dipakai juga oleh beranda dan halaman favorit untuk menampilkan kartu resep.
 */
(function (app) {
  'use strict';

  var utils = app.utils;
  var filters = app.filters;
  var EMPTY_MESSAGE = 'Tidak ada resep yang cocok. Ubah filter atau kata kunci pencarian.';
  var latestRequest = 0;   // penanda agar hasil permintaan lama tidak menimpa yang terbaru

  function renderCard(recipe) {
    return '<article class="card" tabindex="0" data-id="' + recipe.id + '">' +
      '<img src="' + utils.escapeHtml(recipe.image) + '" alt="' + utils.escapeHtml(recipe.title) + '">' +
      '<div class="cb">' +
        '<span class="tag">' + utils.escapeHtml(recipe.categoryName) + '</span>' +
        '<h3>' + utils.escapeHtml(recipe.title) + '</h3>' +
        '<p class="meta">' +
          '<span>⏱ ' + recipe.cookTime + ' menit</span>' +
          '<span>🍽 ' + recipe.servings + ' porsi</span>' +
          '<span class="star">★ ' + utils.formatRatingLabel(recipe.rating) + '</span>' +
        '</p>' +
      '</div></article>';
  }

  /* ---------- Pengambilan data ---------- */

  function buildParams() {
    var params = { sort: filters.sortBy };
    var keyword = $.trim(filters.keyword);
    if (keyword) { params.q = keyword; }
    if (filters.categoryId) { params.category_id = filters.categoryId; }
    if (filters.maxCookTime) { params.max_time = filters.maxCookTime; }
    if (filters.difficulty) { params.difficulty = filters.difficulty; }
    return params;
  }

  /** Mengambil resep sesuai filter dari database lalu menampilkannya. */
  function load() {
    var $grid = $('#grid');
    if (!$grid.length) { return; }   // halaman katalog belum dimuat

    var requestId = ++latestRequest;
    $('#count').text('Memuat resep...');

    app.api.get('recipes.php', buildParams())
      .done(function (response) {
        if (requestId !== latestRequest) { return; }
        app.data.recipes = response.recipes.map(utils.normalizeRecipe);
        render();
      })
      .fail(function (error) {
        if (requestId !== latestRequest) { return; }
        $grid.empty();
        $('#count').text('');
        $('#empty').text(error.message).prop('hidden', false);
      });
  }

  /* ---------- Tampilan ---------- */

  function render() {
    var $grid = $('#grid');
    if (!$grid.length) { return; }

    var recipes = app.data.recipes;
    $grid.html(recipes.map(renderCard).join(''));
    $('#empty').text(EMPTY_MESSAGE).prop('hidden', recipes.length > 0);
    $('#count').text(recipes.length + ' resep ditemukan');
  }

  function highlightActiveCategory() {
    $('.chip').removeClass('on')
      .filter('[data-c="' + filters.categoryId + '"]').addClass('on');
  }

  /** Chip "Semua" (id 0) diikuti satu chip per kategori dari database. */
  function renderCategoryChips() {
    var chips = [{ id: 0, name: 'Semua' }].concat(app.data.categories);
    $('#chips').html(chips.map(function (category) {
      return '<button type="button" class="chip" data-c="' + category.id + '">' + utils.escapeHtml(category.name) + '</button>';
    }).join(''));
  }

  /** Dipanggil setiap kali halaman katalog selesai dimuat lewat Ajax. */
  function init() {
    renderCategoryChips();
    $('#fTime').val(filters.maxCookTime);
    $('#fDiff').val(filters.difficulty);
    $('#fSort').val(filters.sortBy);
    highlightActiveCategory();
    load();
  }

  /* ---------- Event (delegasi, karena halaman dimuat dinamis) ---------- */

  $(document).on('click', '.chip', function () {
    filters.categoryId = +$(this).data('c');
    highlightActiveCategory();
    load();
  });

  $(document).on('change', '#fTime, #fDiff, #fSort', function () {
    filters.maxCookTime = +$('#fTime').val();
    filters.difficulty = $('#fDiff').val();
    filters.sortBy = $('#fSort').val();
    load();
  });

  // Rating atau status favorit berubah di jendela detail: muat ulang daftar agar angkanya terbaru
  $(document).on('resepkita:recipe-changed', load);

  app.catalog = { init: init, load: load, renderCard: renderCard };
})(window.ResepKita);
