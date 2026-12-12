/**
 * Modal detail resep: foto, bahan, langkah, kalkulator porsi, favorit, serta rating dan ulasan.
 * Detail diambil dari database (api/recipe.php) setiap kali modal dibuka.
 */
(function (app) {
  'use strict';

  var utils = app.utils;
  var limits = app.config.portionLimits;
  var $modal, $body;
  var currentRecipe = null;
  var currentServings = 0;
  var hasChanged = false;                       // true jika favorit atau ulasan berubah selama modal terbuka
  var draft = { rating: 0, comment: '' };       // isian ulasan, dijaga agar tidak hilang saat tampilan digambar ulang
  var reviewNote = null;                        // { type, text } pesan hasil kirim ulasan

  /* ---------- Penyusun HTML ---------- */

  function buildMeta(recipe) {
    return '<p class="meta">' +
      '<span>' + utils.escapeHtml(recipe.categoryName) + '</span>' +
      '<span>⏱ ' + recipe.cookTime + ' menit</span>' +
      '<span>Tingkat: ' + utils.escapeHtml(recipe.difficulty) + '</span>' +
      '<span class="star">' + utils.buildStars(recipe.rating) + ' ' + utils.formatRatingLabel(recipe.rating) +
        (recipe.ratingCount ? ' (' + recipe.ratingCount + ')' : '') + '</span>' +
      '<span>Oleh ' + utils.escapeHtml(recipe.author) + '</span>' +
      '</p>';
  }

  /** Resep milik sendiri yang belum disetujui tetap bisa dibuka, dengan keterangan statusnya. */
  function buildStatusBanner(recipe) {
    if (recipe.status === 'disetujui') { return ''; }
    var reason = recipe.status === 'ditolak' && recipe.rejectionNote
      ? ' Alasan: ' + utils.escapeHtml(recipe.rejectionNote) : '';
    return '<p class="note ' + (recipe.status === 'ditolak' ? 'bad' : 'info') + '">Status: ' +
      utils.formatStatus(recipe.status) + '.' + reason + '</p>';
  }

  function buildFavoriteButton() {
    if (currentRecipe.status !== 'disetujui') { return ''; }
    var label = currentRecipe.isFavorite ? '♥ Tersimpan di favorit' : '♡ Simpan ke favorit';
    return '<button id="fav" class="btn ghost sm" type="button">' + label + '</button>';
  }

  function buildPortionControl() {
    return '<span class="calc">Porsi ' +
      '<button class="pm" type="button" data-d="-1" aria-label="Kurangi porsi">−</button>' +
      '<b>' + currentServings + '</b>' +
      '<button class="pm" type="button" data-d="1" aria-label="Tambah porsi">+</button>' +
      '</span>';
  }

  /** Takaran yang tidak berangka (mis. "secukupnya") ditampilkan apa adanya. */
  function buildIngredientLabel(ingredient, scale) {
    if (ingredient.quantity == null) { return ingredient.unit; }
    return $.trim(utils.formatNumber(ingredient.quantity * scale) + ' ' + ingredient.unit);
  }

  function buildIngredientSection() {
    var scale = currentServings / currentRecipe.servings;
    var items = currentRecipe.ingredients.map(function (ingredient) {
      return '<li><b>' + utils.escapeHtml(buildIngredientLabel(ingredient, scale)) + '</b> ' +
        utils.escapeHtml(ingredient.name) + '</li>';
    });
    return '<h3>Bahan ' + buildPortionControl() + '</h3><ul>' + items.join('') + '</ul>';
  }

  function buildStepSection() {
    var items = currentRecipe.steps.map(function (step) {
      return '<li>' + utils.escapeHtml(step) + '</li>';
    });
    return '<h3>Langkah</h3><ol>' + items.join('') + '</ol>';
  }

  /* ---------- Ulasan ---------- */

  function buildReviewList() {
    if (!currentRecipe.reviews.length) { return '<p class="muted">Belum ada ulasan.</p>'; }
    return currentRecipe.reviews.map(function (review) {
      return '<div class="rv">' +
        utils.avatarHtml(review.author, review.avatar) +
        '<div class="rvb">' +
        '<b>' + utils.escapeHtml(review.author) + (review.mine ? ' (kamu)' : '') + '</b> ' +
        '<span class="star">' + utils.buildStars(review.rating) + '</span> ' +
        '<small class="muted">' + utils.formatDate(review.created_at) + '</small>' +
        (review.comment ? '<p>' + utils.escapeHtml(review.comment) + '</p>' : '') +
        '</div></div>';
    }).join('');
  }

  function buildStarButtons() {
    var html = '';
    for (var value = 1; value <= 5; value++) {
      html += '<button type="button" class="rate' + (value <= draft.rating ? ' on' : '') + '" data-r="' + value +
        '" aria-label="' + value + ' bintang">★</button>';
    }
    return html;
  }

  function buildReviewForm() {
    if (currentRecipe.status !== 'disetujui') { return ''; }
    if (!app.user) {
      return '<button type="button" id="rvLogin" class="btn ghost sm">Masuk untuk memberi rating dan ulasan</button>';
    }
    if (currentRecipe.isOwner) { return '<p class="muted">Kamu tidak bisa menilai resep milikmu sendiri.</p>'; }

    var note = reviewNote
      ? '<p class="note ' + reviewNote.type + '">' + utils.escapeHtml(reviewNote.text) + '</p>' : '';
    return '<form id="rvForm" class="rvform" novalidate>' + note +
      '<label>Rating dan ulasanmu</label>' +
      '<div class="stars" role="group" aria-label="Rating">' + buildStarButtons() + '</div>' +
      '<span class="err" id="rvErr"></span>' +
      '<textarea id="rvText" rows="2" maxlength="1000" placeholder="Tulis ulasan (opsional)">' + utils.escapeHtml(draft.comment) + '</textarea>' +
      '<button type="submit" class="btn sm">Kirim ulasan</button></form>';
  }

  function buildReviewSection() {
    return '<h3>Ulasan</h3>' + buildReviewList() + buildReviewForm();
  }

  /* ---------- Tampilan ---------- */

  function render() {
    var scrollTop = $modal.find('.panel').scrollTop();
    $body.html(
      '<img class="mimg" src="' + utils.escapeHtml(currentRecipe.image) + '" alt="">' +
      '<h2>' + utils.escapeHtml(currentRecipe.title) + '</h2>' +
      buildMeta(currentRecipe) +
      buildStatusBanner(currentRecipe) +
      '<p>' + utils.escapeHtml(currentRecipe.description) + '</p>' +
      buildFavoriteButton() +
      buildIngredientSection() +
      buildStepSection() +
      buildReviewSection()
    );
    $modal.find('.panel').scrollTop(scrollTop);
  }

  /** Mengambil detail resep dari database. Mengembalikan promise. */
  function fetchRecipe(recipeId) {
    return app.api.get('recipe.php', { id: recipeId }).done(function (response) {
      currentRecipe = utils.normalizeRecipe(response.recipe);
      if (!currentServings) { currentServings = currentRecipe.servings; }
      var mine = currentRecipe.reviews.filter(function (review) { return review.mine; })[0];
      if (mine && !draft.rating) { draft = { rating: mine.rating, comment: mine.comment || '' }; }
    });
  }

  function open(recipeId) {
    currentRecipe = null;
    currentServings = 0;
    hasChanged = false;
    draft = { rating: 0, comment: '' };
    reviewNote = null;

    $body.html('<p class="load">Memuat resep...</p>');
    $modal.addClass('on');
    $('body').css('overflow', 'hidden');
    $modal.find('.x').focus();

    fetchRecipe(recipeId)
      .done(render)
      .fail(function (error) { $body.html('<p class="load">' + utils.escapeHtml(error.message) + '</p>'); });
  }

  function close() {
    if (!$modal.hasClass('on')) { return; }
    $modal.removeClass('on');
    if (!$('#authModal').hasClass('on')) { $('body').css('overflow', ''); }
    if (hasChanged) { $(document).trigger('resepkita:recipe-changed'); }
  }

  function changeServings(step) {
    currentServings = Math.max(limits.min, Math.min(limits.max, currentServings + step));
    render();
  }

  /* ---------- Aksi (favorit dan ulasan) ---------- */

  function toggleFavorite() {
    app.api.post('favorites.php', { recipe_id: currentRecipe.id })
      .done(function (response) {
        currentRecipe.isFavorite = response.is_favorite;
        hasChanged = true;
        render();
      });
  }

  /** Setelah login dari dalam modal, status favorit dan "ulasanku" perlu dimuat ulang. */
  function reloadAfterLogin(next) {
    fetchRecipe(currentRecipe.id).done(function () {
      render();
      if (next) { next(); }
    });
  }

  function submitReview() {
    if (draft.rating < 1) { $('#rvErr').text('Pilih rating 1 sampai 5 bintang.'); return; }
    var $button = $('#rvForm button[type="submit"]').prop('disabled', true);

    app.api.post('reviews.php', { recipe_id: currentRecipe.id, rating: draft.rating, comment: draft.comment })
      .done(function (response) {
        hasChanged = true;
        reviewNote = { type: 'ok', text: response.message };
        fetchRecipe(currentRecipe.id).done(render);
      })
      .fail(function (error) {
        $('#rvErr').text((error.errors && error.errors.rating) || error.message);
        $button.prop('disabled', false);
      });
  }

  /* ---------- Event ---------- */

  $(function () {
    $modal = $('#modal');
    $body = $('#mbody');

    // Tombol Ubah/Hapus di dalam kartu (area .acts) tidak boleh ikut membuka modal
    $(document).on('click', '.card', function (event) {
      if ($(event.target).closest('.acts').length) { return; }
      open($(this).data('id'));
    });

    $(document).on('keydown', '.card', function (event) {
      if (event.key === 'Enter' && event.target === this) { open($(this).data('id')); }
    });

    $(document).on('click', '.pm', function () {
      changeServings(+$(this).data('d'));
    });

    $(document).on('click', '#fav', function () {
      if (app.user) { toggleFavorite(); return; }
      app.auth.openModal('login', 'Masuk untuk menyimpan resep ke favorit.', function () {
        reloadAfterLogin(function () { if (!currentRecipe.isFavorite) { toggleFavorite(); } });
      });
    });

    $(document).on('click', '#rvLogin', function () {
      app.auth.openModal('login', 'Masuk untuk memberi rating dan ulasan.', reloadAfterLogin);
    });

    $(document).on('click', '.rate', function () {
      draft.rating = +$(this).data('r');
      $('.rate').each(function () { $(this).toggleClass('on', +$(this).data('r') <= draft.rating); });
      $('#rvErr').text('');
    });

    $(document).on('input', '#rvText', function () { draft.comment = this.value; });

    $(document).on('submit', '#rvForm', function (event) {
      event.preventDefault();
      submitReview();
    });

    // Klik area gelap atau tombol silang menutup modal
    $modal.on('click', function (event) {
      if (event.target === this || $(event.target).hasClass('x')) { close(); }
    });

    $(document).on('keydown', function (event) {
      if (event.key === 'Escape' && !event.isDefaultPrevented()) { close(); }
    });
  });

  app.recipeModal = { open: open, close: close };
})(window.ResepKita);
