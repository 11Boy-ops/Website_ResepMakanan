<?php
/**
 * Rating dan ulasan. POST {recipe_id, rating 1-5, comment?}
 * Satu pengguna satu ulasan per resep: mengirim lagi akan memperbarui ulasan sebelumnya.
 * Pemilik resep tidak boleh menilai resepnya sendiri.
 */
require __DIR__ . '/bootstrap.php';

use ResepKita\Core\{Auth, Database, Request, Response};
use ResepKita\Repository\{RecipeRepository, ReviewRepository};

Request::requireMethod('POST');
$user = Auth::requireLogin();
$in = Request::input();

$recipeId = Request::integer($in, 'recipe_id');
$rating = Request::integer($in, 'rating');
$comment = Request::text($in, 'comment', 1000);

$pdo = Database::connection();
$row = (new RecipeRepository($pdo))->find($recipeId);
if (!$row || $row['status'] !== 'disetujui') { Response::fail('Resep tidak ditemukan.', 404); }
if ((int) $row['user_id'] === (int) $user['id']) { Response::fail('Anda tidak dapat menilai resep milik sendiri.', 403); }
if ($rating < 1 || $rating > 5) { Response::fail('Periksa isian ulasan.', 422, ['rating' => 'Pilih rating 1 sampai 5 bintang.']); }

(new ReviewRepository($pdo))->save((int) $user['id'], $recipeId, $rating, $comment !== '' ? $comment : null);

Response::json(['success' => true, 'message' => 'Terima kasih, ulasan Anda tersimpan.']);
