<?php
/** Daftar kategori (publik). recipe_count hanya menghitung resep yang sudah disetujui. */
require __DIR__ . '/bootstrap.php';
require_method('GET');

$rows = db()->query("SELECT c.id, c.category_name AS name, c.description,
                            (SELECT COUNT(*) FROM recipes r WHERE r.category_id = c.id AND r.status = 'disetujui') AS recipe_count
                     FROM categories c ORDER BY c.id")->fetchAll();
foreach ($rows as &$r) { $r['id'] = (int) $r['id']; $r['recipe_count'] = (int) $r['recipe_count']; }
json_out(['success' => true, 'categories' => $rows]);
