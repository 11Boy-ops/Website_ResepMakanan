<?php
/**
 * Moderasi ulasan (admin).
 *   GET   semua ulasan
 *   POST  action=delete, id  (menghapus ulasan yang tidak pantas)
 */
require __DIR__ . '/../bootstrap.php';

use ResepKita\Core\{Auth, Database, Request, Response};
use ResepKita\Repository\ReviewRepository;

$method = Request::requireMethod('GET', 'POST');
Auth::requireAdmin();

$reviews = new ReviewRepository(Database::connection());

if ($method === 'GET') {
    Response::json(['success' => true, 'reviews' => $reviews->listAll()]);
}

$in = Request::input();
if (Request::text($in, 'action') !== 'delete') { Response::fail('Aksi tidak dikenal.', 400); }
if (!$reviews->delete(Request::integer($in, 'id'))) { Response::fail('Ulasan tidak ditemukan.', 404); }
Response::json(['success' => true]);
