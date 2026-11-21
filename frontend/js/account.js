/**
 * Halaman akun pengguna (wajib login): Resep Saya (status moderasi, ubah, hapus),
 * Resep Favorit, dan Profil. Dimuat lewat Ajax seperti halaman lainnya.
 */
(function (app) {
  'use strict';

  var utils = app.utils;
  var rules = app.config.validation;

  function showFlash() {
    if (!app.flash) { return; }
    $('#flash').attr('class', 'note ok').text(app.flash).prop('hidden', false);
    app.flash = '';
  }

  /* ---------- Resep Saya ---------- */

  function renderMyCard(recipe) {
    var reason = recipe.status === 'ditolak' && recipe.rejectionNote
      ? '<p class="rejnote">Alasan penolakan: ' + utils.escapeHtml(recipe.rejectionNote) + '</p>' : '';
    return '<article class="card" tabindex="0" data-id="' + recipe.id + '">' +
      '<img src="' + utils.escapeHtml(recipe.image) + '" alt="' + utils.escapeHtml(recipe.title) + '">' +
      '<div class="cb">' +
        '<span class="tag">' + utils.escapeHtml(recipe.categoryName) + '</span> ' +
        '<span class="st ' + recipe.status + '">' + utils.formatStatus(recipe.status) + '</span>' +
        '<h3>' + utils.escapeHtml(recipe.title) + '</h3>' +
        '<p class="meta"><span>⏱ ' + recipe.cookTime + ' menit</span><span>🍽 ' + recipe.servings + ' porsi</span>' +
          '<span class="star">★ ' + utils.formatRatingLabel(recipe.rating) + '</span></p>' +
        reason +
        '<div class="acts">' +
          '<a class="btn ghost sm" href="#unggah/' + recipe.id + '">Ubah</a>' +
          '<button type="button" class="btn ghost sm" data-del="' + recipe.id + '" data-title="' + utils.escapeHtml(recipe.title) + '">Hapus</button>' +
        '</div>' +
      '</div></article>';
  }

  function loadMyRecipes() {
    app.api.get('my_recipes.php')
      .done(function (response) {
        var recipes = response.recipes.map(utils.normalizeRecipe);
        $('#myGrid').html(recipes.map(renderMyCard).join(''));
        $('#myEmpty').prop('hidden', recipes.length > 0);
        $('#myCount').text(recipes.length ? recipes.length + ' resep' : '');
      })
      .fail(function (error) { $('#myEmpty').text(error.message).prop('hidden', false); });
  }

  function initMyRecipes() {
    showFlash();
    loadMyRecipes();
  }

  $(document).on('click', '[data-del]', function () {
    var recipeId = +$(this).data('del');
    if (!window.confirm('Hapus resep "' + $(this).data('title') + '"? Tindakan ini tidak bisa dibatalkan.')) { return; }
    app.api.post('recipe.php?action=delete', { id: recipeId })
      .done(function () {
        app.flash = 'Resep berhasil dihapus.';
        initMyRecipes();
      })
      .fail(function (error) { $('#flash').attr('class', 'note bad').text(error.message).prop('hidden', false); });
  });

  /* ---------- Favorit ---------- */

  function loadFavorites() {
    app.api.get('favorites.php')
      .done(function (response) {
        var recipes = response.recipes.map(utils.normalizeRecipe);
        $('#favGrid').html(recipes.map(app.catalog.renderCard).join(''));
        $('#favEmpty').prop('hidden', recipes.length > 0);
        $('#favCount').text(recipes.length ? recipes.length + ' resep tersimpan' : '');
      })
      .fail(function (error) { $('#favEmpty').text(error.message).prop('hidden', false); });
  }

  // Favorit dilepas dari jendela detail: daftar ikut diperbarui
  $(document).on('resepkita:recipe-changed', function () {
    if ($('#favGrid').length) { loadFavorites(); }
  });

  /* ---------- Profil ---------- */

  function fillProfile(response) {
    var user = response.user;
    $('#pName').val(user.full_name);
    $('#pEmail').val(user.email);
    $('#pUsername').text('@' + user.username + (user.role === 'admin' ? ' (admin)' : ''));
    $('#pAvatar').attr('src', user.photo || 'images/logo.svg');
    $('#pStats').text(response.recipe_count + ' resep diunggah, ' + response.favorite_count + ' favorit, bergabung ' + utils.formatDate(response.joined));
  }

  function showProfileMessage(type, text) {
    $('#pHasil').attr('class', 'note ' + (type === 'success' ? 'ok' : 'bad')).text(text).prop('hidden', false);
  }

  function validateProfile() {
    var $form = $('#formProfil');
    $form.find('.invalid').removeClass('invalid');
    $form.find('.err').text('');
    $('#pHasil').prop('hidden', true);

    function fail($field, message) {
      $field.addClass('invalid').closest('.fg').find('.err').first().text(message);
      return false;
    }
    var $name = $form.find('[name="full_name"]'), $email = $form.find('[name="email"]');
    var $current = $form.find('[name="current_password"]'), $new = $form.find('[name="new_password"]');
    var file = $form.find('[name="photo"]')[0].files[0];

    var results = [
      $.trim($name.val()).length >= 3 || fail($name, 'Nama lengkap minimal 3 karakter.'),
      rules.emailPattern.test($.trim($email.val())) || fail($email, 'Format email tidak valid.'),
      !$new.val() || $new.val().length >= rules.passwordMinLength || fail($new, 'Kata sandi baru minimal ' + rules.passwordMinLength + ' karakter.'),
      !$new.val() || !!$current.val() || fail($current, 'Isi kata sandi saat ini untuk mengganti kata sandi.'),
      !file || (rules.photoAllowedTypes.indexOf(file.type) > -1 && file.size <= rules.photoMaxBytes) || fail($form.find('[name="photo"]'), 'Foto harus JPG, PNG, atau WEBP, maks. 2 MB.')
    ];
    return results.every(Boolean);
  }

  function initProfile() {
    app.api.get('profile.php').done(fillProfile)
      .fail(function (error) { showProfileMessage('error', error.message); });
  }

  $(document).on('submit', '#formProfil', function (event) {
    event.preventDefault();
    if (!validateProfile()) { return; }
    var $form = $(this), $button = $form.find('button[type="submit"]').prop('disabled', true);

    app.api.upload('profile.php', new FormData(this))
      .done(function (response) {
        app.user = response.user;
        app.auth.renderHeader();
        fillProfile(response);
        $form[0].reset();
        $form.find('[name="full_name"]').val(response.user.full_name);
        $form.find('[name="email"]').val(response.user.email);
        showProfileMessage('success', response.message);
      })
      .fail(function (error) {
        $.each(error.errors || {}, function (name, message) {
          $form.find('[name="' + name + '"]').addClass('invalid').closest('.fg').find('.err').first().text(message);
        });
        showProfileMessage('error', error.message);
      })
      .always(function () { $button.prop('disabled', false); });
  });

  app.account = { initMyRecipes: initMyRecipes, initFavorites: loadFavorites, initProfile: initProfile };
})(window.ResepKita);
