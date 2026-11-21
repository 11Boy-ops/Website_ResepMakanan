<?php
/** Resep milik pengguna yang sedang login beserta status moderasinya (halaman "Resep Saya"). */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/recipe_lib.php';
require_method('GET');
$user = require_login();

$st = db()->prepare(recipe_select_sql() . 'WHERE r.user_id = ? ORDER BY r.created_at DESC, r.id DESC');
$st->execute([$user['id']]);
json_out(['success' => true, 'recipes' => array_map('shape_recipe', $st->fetchAll())]);
