<?php
/** Dashboard admin: jumlah resep per status, pengguna, kategori, dan resep terbaru. */
require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../recipe_lib.php';
require_method('GET');
require_admin();

$counts = ['total' => 0, 'pending' => 0, 'disetujui' => 0, 'ditolak' => 0];
foreach (db()->query('SELECT status, COUNT(*) n FROM recipes GROUP BY status')->fetchAll() as $r) {
    $counts[$r['status']] = (int) $r['n'];
    $counts['total'] += (int) $r['n'];
}
$latest = db()->query(recipe_select_sql() . 'ORDER BY r.created_at DESC, r.id DESC LIMIT 5')->fetchAll();

json_out([
    'success'    => true,
    'counts'     => $counts,
    'users'      => (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'categories' => (int) db()->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
    'latest'     => array_map('shape_recipe', $latest),
]);
