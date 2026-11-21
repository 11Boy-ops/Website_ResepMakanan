<?php
/**
 * Rating dan ulasan. POST {recipe_id, rating 1-5, comment?}
 * Satu pengguna satu ulasan per resep: mengirim lagi akan memperbarui ulasan sebelumnya.
 * Pemilik resep tidak boleh menilai resepnya sendiri.
 */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/recipe_lib.php';

require_method('POST');
$user = require_login();
$in = input();

$recipeId = int_in($in, 'recipe_id');
$rating = int_in($in, 'rating');
$comment = str_in($in, 'comment', 1000);

$row = find_recipe_row($recipeId);
if (!$row || $row['status'] !== 'disetujui') { fail('Resep tidak ditemukan.', 404); }
if ((int) $row['user_id'] === (int) $user['id']) { fail('Anda tidak dapat menilai resep milik sendiri.', 403); }
if ($rating < 1 || $rating > 5) { fail('Periksa isian ulasan.', 422, ['rating' => 'Pilih rating 1 sampai 5 bintang.']); }

db()->prepare('INSERT INTO reviews (user_id, recipe_id, rating, comment) VALUES (?, ?, ?, ?)
               ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), created_at = CURRENT_TIMESTAMP')
    ->execute([$user['id'], $recipeId, $rating, $comment !== '' ? $comment : null]);

json_out(['success' => true, 'message' => 'Terima kasih, ulasan Anda tersimpan.']);
