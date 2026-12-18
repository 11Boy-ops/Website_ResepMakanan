<?php
/**
 * Kelola kategori (admin).
 *   GET   daftar kategori + jumlah resep (semua status)
 *   POST  action=save (id opsional, name, description) | delete (id)
 */
require __DIR__ . '/../bootstrap.php';

use ResepKita\Core\{Auth, Database, Request, Response};
use ResepKita\Repository\CategoryRepository;

$method = Request::requireMethod('GET', 'POST');
Auth::requireAdmin();

$categories = new CategoryRepository(Database::connection());

if ($method === 'GET') {
    Response::json(['success' => true, 'categories' => $categories->listWithTotalCount()]);
}

$in = Request::input();
$id = Request::integer($in, 'id');

if (Request::text($in, 'action') === 'delete') {
    $c = $categories->findWithCount($id);
    if (!$c) { Response::fail('Kategori tidak ditemukan.', 404); }
    if ((int) $c['n'] > 0) { Response::fail('Kategori "' . $c['category_name'] . '" masih dipakai ' . $c['n'] . ' resep, pindahkan dulu.', 409); }
    $categories->delete($id);
    Response::json(['success' => true]);
}

$name = Request::text($in, 'name', 100);
$desc = Request::text($in, 'description', 500);
$e = [];
if ($name === '') { $e['name'] = 'Nama kategori wajib diisi.'; }
elseif (mb_strlen($name) < 3) { $e['name'] = 'Nama minimal 3 karakter.'; }
elseif (mb_strlen($name) > 30) { $e['name'] = 'Nama maksimal 30 karakter.'; }
elseif (!preg_match('/^[\p{L}\s&-]+$/u', $name)) { $e['name'] = 'Nama hanya boleh berisi huruf, spasi, & dan -.'; }
elseif ($categories->nameTaken($name, $id)) { $e['name'] = 'Kategori "' . $name . '" sudah ada.'; }
if ($desc === '') { $e['description'] = 'Deskripsi wajib diisi.'; }
elseif (mb_strlen($desc) < 10) { $e['description'] = 'Deskripsi minimal 10 karakter.'; }
elseif (mb_strlen($desc) > 120) { $e['description'] = 'Deskripsi maksimal 120 karakter.'; }
if ($e) { Response::fail('Periksa kembali isian kategori.', 422, $e); }

if ($id > 0) {
    $categories->update($id, $name, $desc);
    if (!$categories->exists($id)) { Response::fail('Kategori tidak ditemukan.', 404); }
} else {
    $id = $categories->create($name, $desc);
}
Response::json(['success' => true, 'id' => $id]);
