<?php
/** Fungsi bersama untuk endpoint yang berhubungan dengan resep. */
declare(strict_types=1);

const DIFFICULTIES = ['mudah', 'sedang', 'sulit'];
const MAX_ROWS = 20;

/** SELECT dasar resep + kategori, penulis, rating rata-rata, dan jumlah ulasan (tanpa GROUP BY). */
function recipe_select_sql(): string
{
    return 'SELECT r.id, r.user_id, r.category_id, r.title, r.description, r.photo, r.servings, r.cook_time,
                   r.difficulty, r.status, r.rejection_note, r.created_at,
                   c.category_name, u.full_name AS author,
                   (SELECT COALESCE(ROUND(AVG(v.rating), 1), 0) FROM reviews v WHERE v.recipe_id = r.id) AS rating,
                   (SELECT COUNT(*) FROM reviews v WHERE v.recipe_id = r.id) AS rating_count
            FROM recipes r
            JOIN categories c ON c.id = r.category_id
            JOIN users u ON u.id = r.user_id ';
}

function shape_recipe(array $r): array
{
    return [
        'id'             => (int) $r['id'],
        'title'          => $r['title'],
        'description'    => $r['description'],
        'category_id'    => (int) $r['category_id'],
        'category_name'  => $r['category_name'],
        'image'          => upload_url('recipes', $r['photo']),
        'servings'       => (int) $r['servings'],
        'cook_time'      => (int) $r['cook_time'],
        'difficulty'     => $r['difficulty'],
        'rating'         => (float) $r['rating'],
        'rating_count'   => (int) $r['rating_count'],
        'status'         => $r['status'],
        'rejection_note' => $r['rejection_note'],
        'author'         => $r['author'],
        'created_at'     => iso_date($r['created_at']),
    ];
}

function find_recipe_row(int $id): ?array
{
    $st = db()->prepare(recipe_select_sql() . 'WHERE r.id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function fetch_ingredients(int $recipeId): array
{
    $st = db()->prepare('SELECT ingredient_name AS name, quantity FROM recipe_ingredients WHERE recipe_id = ? ORDER BY id');
    $st->execute([$recipeId]);
    return $st->fetchAll();
}

function fetch_steps(int $recipeId): array
{
    $st = db()->prepare('SELECT instruction FROM recipe_steps WHERE recipe_id = ? ORDER BY step_number');
    $st->execute([$recipeId]);
    return array_column($st->fetchAll(), 'instruction');
}

/**
 * Memvalidasi isi form resep (aturan sama dengan validasi jQuery di frontend).
 * Mengembalikan [data bersih, daftar galat per field].
 */
function validate_recipe_input(array $in): array
{
    $e = [];
    $d = [
        'title'       => str_in($in, 'title', 150),
        'category_id' => int_in($in, 'category_id'),
        'difficulty'  => str_in($in, 'difficulty', 20),
        'description' => str_in($in, 'description', 2000),
        'servings'    => int_in($in, 'servings'),
        'cook_time'   => int_in($in, 'cook_time'),
    ];

    if (mb_strlen($d['title']) < 5) { $e['title'] = 'Judul minimal 5 karakter.'; }
    $st = db()->prepare('SELECT 1 FROM categories WHERE id = ?');
    $st->execute([$d['category_id']]);
    if (!$st->fetchColumn()) { $e['category_id'] = 'Pilih kategori resep.'; }
    if (!in_array($d['difficulty'], DIFFICULTIES, true)) { $e['difficulty'] = 'Pilih tingkat kesulitan.'; }
    if (mb_strlen($d['description']) < 20) { $e['description'] = 'Deskripsi minimal 20 karakter.'; }
    if ($d['servings'] < 1 || $d['servings'] > 50) { $e['servings'] = 'Isi porsi antara 1 sampai 50.'; }
    if ($d['cook_time'] < 1 || $d['cook_time'] > 600) { $e['cook_time'] = 'Isi waktu antara 1 sampai 600 menit.'; }

    $names = (array) ($in['ingredient_name'] ?? []);
    $qtys  = (array) ($in['quantity'] ?? []);
    $d['ingredients'] = [];
    foreach ($names as $i => $name) {
        $name = is_string($name) ? trim($name) : '';
        $qty  = isset($qtys[$i]) && is_string($qtys[$i]) ? trim($qtys[$i]) : '';
        if ($name === '' || $qty === '' || mb_strlen($name) > 100 || mb_strlen($qty) > 50) {
            $e['ingredients'] = 'Nama bahan dan takaran wajib diisi di setiap baris.';
            break;
        }
        $d['ingredients'][] = ['name' => $name, 'quantity' => $qty];
    }
    if (!$d['ingredients'] && !isset($e['ingredients'])) { $e['ingredients'] = 'Tambahkan minimal satu bahan.'; }
    if (count($d['ingredients']) > MAX_ROWS) { $e['ingredients'] = 'Maksimal ' . MAX_ROWS . ' bahan.'; }

    $d['steps'] = [];
    foreach ((array) ($in['instruction'] ?? []) as $step) {
        $step = is_string($step) ? trim($step) : '';
        if (mb_strlen($step) < 10) { $e['steps'] = 'Setiap langkah minimal 10 karakter.'; break; }
        $d['steps'][] = $step;
    }
    if (!$d['steps'] && !isset($e['steps'])) { $e['steps'] = 'Tambahkan minimal satu langkah.'; }
    if (count($d['steps']) > MAX_ROWS) { $e['steps'] = 'Maksimal ' . MAX_ROWS . ' langkah.'; }

    return [$d, $e];
}

/** Mengganti seluruh bahan dan langkah sebuah resep (dipanggil di dalam transaksi). */
function replace_recipe_children(int $recipeId, array $ingredients, array $steps): void
{
    $pdo = db();
    $pdo->prepare('DELETE FROM recipe_ingredients WHERE recipe_id = ?')->execute([$recipeId]);
    $pdo->prepare('DELETE FROM recipe_steps WHERE recipe_id = ?')->execute([$recipeId]);
    $si = $pdo->prepare('INSERT INTO recipe_ingredients (recipe_id, ingredient_name, quantity) VALUES (?, ?, ?)');
    foreach ($ingredients as $row) { $si->execute([$recipeId, $row['name'], $row['quantity']]); }
    $ss = $pdo->prepare('INSERT INTO recipe_steps (recipe_id, step_number, instruction) VALUES (?, ?, ?)');
    foreach ($steps as $n => $text) { $ss->execute([$recipeId, $n + 1, $text]); }
}
