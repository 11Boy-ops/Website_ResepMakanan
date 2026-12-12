<?php
/**
 * Moderasi ulasan (admin).
 *   GET   semua ulasan
 *   POST  action=delete, id  (menghapus ulasan yang tidak pantas)
 */
require __DIR__ . '/../bootstrap.php';

$method = require_method('GET', 'POST');
require_admin();

if ($method === 'GET') {
    $rows = db()->query('SELECT v.id, v.rating, v.comment, v.created_at, u.full_name AS author, u.photo, r.title AS recipe_title
                         FROM reviews v JOIN users u ON u.id = v.user_id JOIN recipes r ON r.id = v.recipe_id
                         ORDER BY v.created_at DESC, v.id DESC')->fetchAll();
        foreach ($rows as &$r) {
        $r['id'] = (int) $r['id']; $r['rating'] = (int) $r['rating']; $r['created_at'] = iso_date($r['created_at']);
        $r['avatar'] = $r['photo'] ? upload_url('profiles', $r['photo']) : null;
        unset($r['photo']);
    }
    json_out(['success' => true, 'reviews' => $rows]);
}

$in = input();
if (str_in($in, 'action') !== 'delete') { fail('Aksi tidak dikenal.', 400); }
$st = db()->prepare('DELETE FROM reviews WHERE id = ?');
$st->execute([int_in($in, 'id')]);
if ($st->rowCount() === 0) { fail('Ulasan tidak ditemukan.', 404); }
json_out(['success' => true]);
