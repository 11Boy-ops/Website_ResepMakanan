<?php
/**
 * Daftar resep berstatus disetujui (publik, tanpa login).
 * Parameter: q (judul/bahan), category_id, max_time, difficulty, sort (rating|time|newest|popular), limit
 */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/recipe_lib.php';
require_method('GET');

$where = ["r.status = 'disetujui'"];
$args = [];

$q = trim((string) ($_GET['q'] ?? ''));
if ($q !== '') {
    $kw = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], mb_substr($q, 0, 100)) . '%';
    $where[] = "(r.title LIKE ? ESCAPE '|' OR EXISTS (SELECT 1 FROM recipe_ingredients i
                 WHERE i.recipe_id = r.id AND i.ingredient_name LIKE ? ESCAPE '|'))";
    array_push($args, $kw, $kw);
}
if (($cat = int_in($_GET, 'category_id')) > 0) { $where[] = 'r.category_id = ?'; $args[] = $cat; }
if (($max = int_in($_GET, 'max_time')) > 0)    { $where[] = 'r.cook_time <= ?';  $args[] = $max; }
$diff = (string) ($_GET['difficulty'] ?? '');
if (in_array($diff, DIFFICULTIES, true)) { $where[] = 'r.difficulty = ?'; $args[] = $diff; }

$order = match ($_GET['sort'] ?? 'rating') {
    'time'   => 'r.cook_time ASC, rating DESC',
    'newest' => 'r.created_at DESC',
    // Untuk "Resep Pilihan": rating dirata-ratakan dengan nilai awal agar 1 ulasan saja tidak langsung menang.
    'popular' => '((SELECT COALESCE(SUM(v.rating), 0) FROM reviews v WHERE v.recipe_id = r.id) + 10.5) / (rating_count + 3) DESC, r.created_at DESC',
    default  => 'rating DESC, rating_count DESC, r.created_at DESC',
};
$limit = min(max(int_in($_GET, 'limit', 100), 1), 100);

$st = db()->prepare(recipe_select_sql() . 'WHERE ' . implode(' AND ', $where) . " ORDER BY $order LIMIT $limit");
$st->execute($args);
json_out(['success' => true, 'recipes' => array_map('shape_recipe', $st->fetchAll())]);
