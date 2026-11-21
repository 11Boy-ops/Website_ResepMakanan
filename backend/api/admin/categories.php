<?php
/**
 * Kelola kategori (admin).
 *   GET   daftar kategori + jumlah resep (semua status)
 *   POST  action=save (id opsional, name, description) | delete (id)
 */
require __DIR__ . '/../bootstrap.php';

$method = require_method('GET', 'POST');
require_admin();

if ($method === 'GET') {
    $rows = db()->query('SELECT c.id, c.category_name AS name, c.description,
                                (SELECT COUNT(*) FROM recipes r WHERE r.category_id = c.id) AS recipe_count
                         FROM categories c ORDER BY c.id')->fetchAll();
    foreach ($rows as &$r) { $r['id'] = (int) $r['id']; $r['recipe_count'] = (int) $r['recipe_count']; }
    json_out(['success' => true, 'categories' => $rows]);
}

$in = input();
$id = int_in($in, 'id');

if (str_in($in, 'action') === 'delete') {
    $st = db()->prepare('SELECT category_name, (SELECT COUNT(*) FROM recipes WHERE category_id = c.id) AS n FROM categories c WHERE id = ?');
    $st->execute([$id]);
    $c = $st->fetch();
    if (!$c) { fail('Kategori tidak ditemukan.', 404); }
    if ((int) $c['n'] > 0) { fail('Kategori "' . $c['category_name'] . '" masih dipakai ' . $c['n'] . ' resep, pindahkan dulu.', 409); }
    db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
    json_out(['success' => true]);
}

$name = str_in($in, 'name', 100);
$desc = str_in($in, 'description', 500);
$e = [];
if ($name === '') { $e['name'] = 'Nama kategori wajib diisi.'; }
elseif (mb_strlen($name) < 3) { $e['name'] = 'Nama minimal 3 karakter.'; }
elseif (mb_strlen($name) > 30) { $e['name'] = 'Nama maksimal 30 karakter.'; }
elseif (!preg_match('/^[\p{L}\s&-]+$/u', $name)) { $e['name'] = 'Nama hanya boleh berisi huruf, spasi, & dan -.'; }
else {
    $st = db()->prepare('SELECT 1 FROM categories WHERE category_name = ? AND id <> ?');
    $st->execute([$name, $id]);
    if ($st->fetchColumn()) { $e['name'] = 'Kategori "' . $name . '" sudah ada.'; }
}
if ($desc === '') { $e['description'] = 'Deskripsi wajib diisi.'; }
elseif (mb_strlen($desc) < 10) { $e['description'] = 'Deskripsi minimal 10 karakter.'; }
elseif (mb_strlen($desc) > 120) { $e['description'] = 'Deskripsi maksimal 120 karakter.'; }
if ($e) { fail('Periksa kembali isian kategori.', 422, $e); }

if ($id > 0) {
    $st = db()->prepare('UPDATE categories SET category_name = ?, description = ? WHERE id = ?');
    $st->execute([$name, $desc, $id]);
    $exists = db()->prepare('SELECT 1 FROM categories WHERE id = ?');
    $exists->execute([$id]);
    if (!$exists->fetchColumn()) { fail('Kategori tidak ditemukan.', 404); }
} else {
    db()->prepare('INSERT INTO categories (category_name, description) VALUES (?, ?)')->execute([$name, $desc]);
    $id = (int) db()->lastInsertId();
}
json_out(['success' => true, 'id' => $id]);
