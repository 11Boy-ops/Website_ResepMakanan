<?php
/**
 * Satu resep.
 *   GET  ?id=N                detail (disetujui untuk semua; pending/ditolak hanya pemilik dan admin)
 *   POST (multipart/form)     simpan resep baru, atau ubah jika id ada (login; hanya milik sendiri)
 *   POST ?action=delete       hapus resep milik sendiri (field id)
 * Resep baru atau yang diubah selalu berstatus pending sampai dimoderasi admin.
 */
require __DIR__ . '/bootstrap.php';

use ResepKita\Core\{Auth, Database, Request, Response};
use ResepKita\Repository\{FavoriteRepository, RecipeRepository, ReviewRepository};
use ResepKita\Service\{ImageUploader, RecipeValidator};

$method = Request::requireMethod('GET', 'POST');
$user = Auth::currentUser();

$pdo = Database::connection();
$recipes = new RecipeRepository($pdo);

/* ---------- GET: detail ---------- */
if ($method === 'GET') {
    $row = $recipes->find(Request::integer($_GET, 'id'));
    if (!$row) { Response::fail('Resep tidak ditemukan.', 404); }
    $isOwner = $user && (int) $user['id'] === (int) $row['user_id'];
    $isAdmin = $user && $user['role'] === 'admin';
    if ($row['status'] !== 'disetujui' && !$isOwner && !$isAdmin) { Response::fail('Resep tidak ditemukan.', 404); }

    $recipeId = (int) $row['id'];
    $recipe = RecipeRepository::shape($row);
    $recipe['ingredients'] = $recipes->ingredients($recipeId);
    $recipe['steps'] = $recipes->steps($recipeId);
    $recipe['is_owner'] = $isOwner;
    $recipe['reviews'] = (new ReviewRepository($pdo))->forRecipe($recipeId, $user ? (int) $user['id'] : null);
    $recipe['is_favorite'] = $user ? (new FavoriteRepository($pdo))->isFavorite((int) $user['id'], $recipeId) : false;
    Response::json(['success' => true, 'recipe' => $recipe]);
}

/* ---------- POST ---------- */
$user = Auth::requireLogin();
$in = Request::input();

if (($_GET['action'] ?? '') === 'delete') {
    $row = $recipes->find(Request::integer($in, 'id'));
    if (!$row || (int) $row['user_id'] !== (int) $user['id']) { Response::fail('Resep tidak ditemukan.', 404); }
    $recipes->delete((int) $row['id']);
    ImageUploader::delete('recipes', $row['photo']);
    Response::json(['success' => true]);
}

$editId = Request::integer($in, 'id');
$existing = null;
if ($editId > 0) {
    $existing = $recipes->find($editId);
    if (!$existing || (int) $existing['user_id'] !== (int) $user['id']) { Response::fail('Resep tidak ditemukan.', 404); }
}

[$data, $errors] = (new RecipeValidator($pdo))->validate($in);
$hasNewPhoto = !empty($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE;
if (!$existing && !$hasNewPhoto) { $errors['photo'] = 'Pilih foto resep.'; }
if ($errors) { Response::fail('Periksa kembali isian resep.', 422, $errors); }

$newPhoto = ImageUploader::store('photo', 'recipes');   // gagal validasi -> Response::fail() otomatis

try {
    $recipeId = $recipes->save((int) $user['id'], $data, $newPhoto, $existing);
} catch (Throwable $e) {
    ImageUploader::delete('recipes', $newPhoto);
    throw $e;
}
if ($existing && $newPhoto) { ImageUploader::delete('recipes', $existing['photo']); }

Response::json(['success' => true, 'id' => $recipeId, 'status' => 'pending',
          'message' => $existing ? 'Resep diperbarui dan menunggu moderasi ulang oleh admin.'
                                 : 'Resep berhasil dikirim dan menunggu persetujuan admin.'], $existing ? 200 : 201);
