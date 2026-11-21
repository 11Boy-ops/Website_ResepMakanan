/**
 * Halaman Unggah Resep (item 2.c): baris bahan dan langkah dinamis, validasi jQuery
 * sebelum submit, lalu pengiriman resep beserta foto ke server (api/recipe.php).
 * Resep baru berstatus "pending" sampai disetujui admin. Alamat #unggah/ID membuka mode ubah resep.
 */
(function (app) {
  'use strict';

  var utils = app.utils;
  var rules = app.config.validation;
  var editingId = 0;   // 0 = resep baru, selain itu id resep yang sedang diubah

  /* ---------- Baris bahan dan langkah ---------- */

  function buildIngredientRow(name, quantity) {
    return '<div class="row">' +
      '<input name="ingredient_name[]" placeholder="Nama bahan" aria-label="Nama bahan" value="' + utils.escapeHtml(name) + '">' +
      '<input name="quantity[]" placeholder="Takaran, mis. 2 sdm" aria-label="Takaran" value="' + utils.escapeHtml(quantity) + '">' +
      '<button type="button" class="del" aria-label="Hapus bahan">×</button></div>';
  }

  function buildStepRow(text) {
    return '<div class="row">' +
      '<textarea name="instruction[]" rows="2" placeholder="Tulis langkah memasak" aria-label="Langkah">' + utils.escapeHtml(text) + '</textarea>' +
      '<button type="button" class="del" aria-label="Hapus langkah">×</button></div>';
  }

  function resetRows() {
    $('#listB').html(buildIngredientRow('', ''));
    $('#listL').html(buildStepRow(''));
  }

  function addRow(listSelector, buildRow) {
    var $list = $(listSelector);
    if ($list.children().length < rules.maxRowsPerList) { $list.append(buildRow('', '')); }
  }

  /* ---------- Mode ubah resep ---------- */

  function showMessage(type, text) {
    $('#hasil').attr('class', 'note ' + (type === 'success' ? 'ok' : 'bad')).text(text).prop('hidden', false);
  }

  function fillForm(recipe) {
    $('#title').val(recipe.title);
    $('#category_id').val(recipe.categoryId);
    $('#difficulty').val(recipe.difficulty);
    $('#description').val(recipe.description);
    $('#servings').val(recipe.servings);
    $('#cook_time').val(recipe.cookTime);
    $('#prev').attr('src', recipe.image).prop('hidden', false);
    $('#listB').html(recipe.ingredients.map(function (item) { return buildIngredientRow(item.name, item.text); }).join(''));
    $('#listL').html(recipe.steps.map(buildStepRow).join(''));
  }

  function enterEditMode(recipeId) {
    $('#formTitle').text('Ubah Resep');
    $('#formHint').text('Setelah disimpan, resep kembali berstatus menunggu dan akan diperiksa admin lagi sebelum tampil di Katalog.');
    $('#photoLabel').text('Foto utama (kosongkan jika tidak ingin mengganti; JPG, PNG, atau WEBP, maks. 2 MB)');
    $('#kirim').text('Simpan Perubahan');

    app.api.get('recipe.php', { id: recipeId })
      .done(function (response) {
        var recipe = utils.normalizeRecipe(response.recipe);
        if (!recipe.isOwner) { $('#formResep').prop('hidden', true); showMessage('error', 'Resep ini bukan milikmu.'); return; }
        editingId = recipe.id;
        fillForm(recipe);
      })
      .fail(function (error) { $('#formResep').prop('hidden', true); showMessage('error', error.message); });
  }

  /** Dipanggil setiap kali halaman unggah selesai dimuat lewat Ajax (dan pengguna sudah login). */
  function init(recipeId) {
    editingId = 0;
    $('#category_id').append(app.data.categories.map(function (category) {
      return '<option value="' + category.id + '">' + utils.escapeHtml(category.name) + '</option>';
    }).join(''));
    resetRows();
    if (recipeId) { enterEditMode(+recipeId); }
  }

  /* ---------- Validasi ---------- */

  function getField(name) {
    return $('#formResep').find('[name="' + name + '"]');
  }

  function clearErrors() {
    $('#formResep .invalid').removeClass('invalid');
    $('#formResep .err').text('');
    $('#hasil').prop('hidden', true);
  }

  /** Menandai field salah dan menampilkan pesannya. Selalu mengembalikan false. */
  function markInvalid($element, message) {
    $element.addClass('invalid');
    $element.closest('.fg').find('.err').first().text(message);
    return false;
  }

  function validateMinLength(name, minLength, message) {
    var $field = getField(name);
    return $.trim($field.val()).length >= minLength || markInvalid($field, message);
  }

  function validateSelected(name, message) {
    var $field = getField(name);
    return !!$field.val() || markInvalid($field, message);
  }

  function validateNumberInRange(name, range, message) {
    var $field = getField(name);
    var value = +$field.val();
    return (value >= range.min && value <= range.max) || markInvalid($field, message);
  }

  /** Foto wajib untuk resep baru; saat mengubah resep, foto boleh dikosongkan (tetap memakai foto lama). */
  function validatePhoto() {
    var $field = getField('photo');
    var file = $field[0].files[0];
    if (!file) { return editingId ? true : markInvalid($field, 'Pilih foto resep.'); }
    if (rules.photoAllowedTypes.indexOf(file.type) < 0) {
      return markInvalid($field, 'Format foto harus JPG, PNG, atau WEBP.');
    }
    if (file.size > rules.photoMaxBytes) { return markInvalid($field, 'Ukuran foto maksimal 2 MB.'); }
    return true;
  }

  /** Setiap baris bahan wajib punya nama dan takaran. */
  function validateIngredients() {
    var isValid = true;
    $('#listB .row').each(function () {
      var hasEmptyInput = false;
      $(this).find('input').each(function () {
        if (!$.trim(this.value)) { $(this).addClass('invalid'); hasEmptyInput = true; }
      });
      if (hasEmptyInput) {
        $('#gB .err').text('Nama bahan dan takaran wajib diisi di setiap baris.');
        isValid = false;
        return false;   // berhenti di baris pertama yang salah
      }
    });
    return isValid;
  }

  /** Setiap langkah wajib minimal stepMinLength karakter. */
  function validateSteps() {
    var isValid = true;
    $('#listL textarea').each(function () {
      if ($.trim(this.value).length < rules.stepMinLength) {
        $(this).addClass('invalid');
        $('#gL .err').text('Setiap langkah minimal ' + rules.stepMinLength + ' karakter.');
        isValid = false;
        return false;
      }
    });
    return isValid;
  }

  function validateForm() {
    clearErrors();
    // Semua validator dijalankan agar seluruh kesalahan tampil sekaligus
    var results = [
      validateMinLength('title', rules.titleMinLength, 'Judul minimal ' + rules.titleMinLength + ' karakter.'),
      validateSelected('category_id', 'Pilih kategori resep.'),
      validateSelected('difficulty', 'Pilih tingkat kesulitan.'),
      validateMinLength('description', rules.descriptionMinLength, 'Deskripsi minimal ' + rules.descriptionMinLength + ' karakter.'),
      validateNumberInRange('servings', rules.servings, 'Isi porsi antara ' + rules.servings.min + ' sampai ' + rules.servings.max + '.'),
      validateNumberInRange('cook_time', rules.cookTimeMinutes, 'Isi waktu antara ' + rules.cookTimeMinutes.min + ' sampai ' + rules.cookTimeMinutes.max + ' menit.'),
      validatePhoto(),
      validateIngredients(),
      validateSteps()
    ];
    var isValid = results.every(Boolean);
    if (!isValid) { $('#formResep .invalid').first().focus(); }
    return isValid;
  }

  /* ---------- Pengiriman ke server ---------- */

  /** Galat dari validasi server ditampilkan di field yang sama dengan validasi jQuery. */
  function showServerErrors(error) {
    $.each(error.errors || {}, function (field, message) {
      if (field === 'ingredients') { $('#gB .err').text(message); }
      else if (field === 'steps') { $('#gL .err').text(message); }
      else { markInvalid(getField(field), message); }
    });
    showMessage('error', error.message);
  }

  function saveRecipe(form) {
    var $button = $('#kirim').prop('disabled', true).text('Menyimpan...');
    var formData = new FormData(form);
    if (editingId) { formData.append('id', editingId); }

    app.api.upload('recipe.php', formData)
      .done(function (response) {
        app.flash = response.message;
        location.hash = '#saya';   // sesuai activity diagram: pengguna melihat status di Resep Saya
      })
      .fail(function (error) {
        if (error.status === 401) { app.router.refresh(); return; }
        showServerErrors(error);
      })
      .always(function () { $button.prop('disabled', false).text(editingId ? 'Simpan Perubahan' : 'Simpan Resep'); });
  }

  /* ---------- Event (delegasi, karena halaman dimuat dinamis) ---------- */

  $(document).on('click', '#addB', function () { addRow('#listB', buildIngredientRow); });
  $(document).on('click', '#addL', function () { addRow('#listL', buildStepRow); });

  // Baris terakhir tidak boleh dihapus
  $(document).on('click', '.del', function () {
    var $row = $(this).closest('.row');
    if ($row.parent().children().length > 1) { $row.remove(); }
  });

  // Pesan error hilang begitu pengguna memperbaiki isian
  $(document).on('input change', '#formResep .invalid', function () {
    $(this).removeClass('invalid').closest('.fg').find('.err').text('');
  });

  $(document).on('change', '#photo', function () {
    var file = this.files[0];
    if (!file || !/^image\//.test(file.type)) { $('#prev').prop('hidden', true); return; }
    var reader = new FileReader();
    reader.onload = function (event) { $('#prev').attr('src', event.target.result).prop('hidden', false); };
    reader.readAsDataURL(file);
  });

  $(document).on('submit', '#formResep', function (event) {
    event.preventDefault();
    if (validateForm()) { saveRecipe(this); }
  });

  app.uploadForm = { init: init };
})(window.ResepKita);
