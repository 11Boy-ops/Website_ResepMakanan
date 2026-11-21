<?php
/**
 * Resep favorit pengguna.
 *   GET   daftar resep favorit (yang masih disetujui)
 *   POST  {recipe_id} menambah atau menghapus dari favorit (toggle)
 */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/recipe_lib.php';

$method = require_method('GET', 'POST');
$user = require_login();

if ($method === 'GET') {
    $st = db()->prepare(recipe_select_sql() . "JOIN favorites f ON f.recipe_id = r.id
                         WHERE f.user_id = ? AND r.status = 'disetujui' ORDER BY f.created_at DESC");
    $st->execute([$user['id']]);
    json_out(['success' => true, 'recipes' => array_map('shape_recipe', $st->fetchAll())]);
}

$recipeId = int_in(input(), 'recipe_id');
$row = find_recipe_row($recipeId);
if (!$row || $row['status'] !== 'disetujui') { fail('Resep tidak ditemukan.', 404); }

$del = db()->prepare('DELETE FROM favorites WHERE user_id = ? AND recipe_id = ?');
$del->execute([$user['id'], $recipeId]);
if ($del->rowCount() > 0) { json_out(['success' => true, 'is_favorite' => false]); }

db()->prepare('INSERT IGNORE INTO favorites (user_id, recipe_id) VALUES (?, ?)')->execute([$user['id'], $recipeId]);
json_out(['success' => true, 'is_favorite' => true]);
