<?php
/**
 * Satu resep.
 *   GET  ?id=N                detail (disetujui untuk semua; pending/ditolak hanya pemilik dan admin)
 *   POST (multipart/form)     simpan resep baru, atau ubah jika id ada (login; hanya milik sendiri)
 *   POST ?action=delete       hapus resep milik sendiri (field id)
 * Resep baru atau yang diubah selalu berstatus pending sampai dimoderasi admin.
 */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/recipe_lib.php';

$method = require_method('GET', 'POST');
$user = current_user();

/* ---------- GET: detail ---------- */
if ($method === 'GET') {
    $row = find_recipe_row(int_in($_GET, 'id'));
    if (!$row) { fail('Resep tidak ditemukan.', 404); }
    $isOwner = $user && (int) $user['id'] === (int) $row['user_id'];
    $isAdmin = $user && $user['role'] === 'admin';
    if ($row['status'] !== 'disetujui' && !$isOwner && !$isAdmin) { fail('Resep tidak ditemukan.', 404); }

    $recipe = shape_recipe($row);
    $recipe['ingredients'] = fetch_ingredients((int) $row['id']);
    $recipe['steps'] = fetch_steps((int) $row['id']);
    $recipe['is_owner'] = $isOwner;

    $st = db()->prepare('SELECT v.id, v.user_id, v.rating, v.comment, v.created_at, u.full_name, u.photo
                         FROM reviews v JOIN users u ON u.id = v.user_id WHERE v.recipe_id = ? ORDER BY v.created_at DESC');
    $st->execute([$row['id']]);
    $recipe['reviews'] = array_map(fn ($v) => [
        'id' => (int) $v['id'], 'author' => $v['full_name'], 'avatar' => $v['photo'] ? upload_url('profiles', $v['photo']) : null, 'rating' => (int) $v['rating'],
        'comment' => $v['comment'], 'created_at' => iso_date($v['created_at']),
        'mine' => $user && (int) $user['id'] === (int) $v['user_id'],
    ], $st->fetchAll());

    $recipe['is_favorite'] = false;
    if ($user) {
        $st = db()->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND recipe_id = ?');
        $st->execute([$user['id'], $row['id']]);
        $recipe['is_favorite'] = (bool) $st->fetchColumn();
    }
    json_out(['success' => true, 'recipe' => $recipe]);
}

/* ---------- POST ---------- */
$user = require_login();
$in = input();

if (($_GET['action'] ?? '') === 'delete') {
    $row = find_recipe_row(int_in($in, 'id'));
    if (!$row || (int) $row['user_id'] !== (int) $user['id']) { fail('Resep tidak ditemukan.', 404); }
    db()->prepare('DELETE FROM recipes WHERE id = ?')->execute([$row['id']]);
    delete_uploaded_image('recipes', $row['photo']);
    json_out(['success' => true]);
}

$editId = int_in($in, 'id');
$existing = null;
if ($editId > 0) {
    $existing = find_recipe_row($editId);
    if (!$existing || (int) $existing['user_id'] !== (int) $user['id']) { fail('Resep tidak ditemukan.', 404); }
}

[$data, $errors] = validate_recipe_input($in);
$hasNewPhoto = !empty($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE;
if (!$existing && !$hasNewPhoto) { $errors['photo'] = 'Pilih foto resep.'; }
if ($errors) { fail('Periksa kembali isian resep.', 422, $errors); }

$newPhoto = store_uploaded_image('photo', 'recipes');   // gagal validasi -> fail() otomatis

$pdo = db();
try {
    $pdo->beginTransaction();
    if ($existing) {
        $pdo->prepare("UPDATE recipes SET category_id = ?, title = ?, description = ?, photo = ?, servings = ?, cook_time = ?,
                       difficulty = ?, status = 'pending', rejection_note = NULL, approved_by = NULL WHERE id = ?")
            ->execute([$data['category_id'], $data['title'], $data['description'], $newPhoto ?: $existing['photo'],
                       $data['servings'], $data['cook_time'], $data['difficulty'], $existing['id']]);
        $recipeId = (int) $existing['id'];
    } else {
        $pdo->prepare("INSERT INTO recipes (user_id, category_id, title, description, photo, servings, cook_time, difficulty, status)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')")
            ->execute([$user['id'], $data['category_id'], $data['title'], $data['description'], $newPhoto,
                       $data['servings'], $data['cook_time'], $data['difficulty']]);
        $recipeId = (int) $pdo->lastInsertId();
    }
    replace_recipe_children($recipeId, $data['ingredients'], $data['steps']);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    delete_uploaded_image('recipes', $newPhoto);
    throw $e;
}
if ($existing && $newPhoto) { delete_uploaded_image('recipes', $existing['photo']); }

json_out(['success' => true, 'id' => $recipeId, 'status' => 'pending',
          'message' => $existing ? 'Resep diperbarui dan menunggu moderasi ulang oleh admin.'
                                 : 'Resep berhasil dikirim dan menunggu persetujuan admin.'], $existing ? 200 : 201);
