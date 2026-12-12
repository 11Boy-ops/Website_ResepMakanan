<?php
declare(strict_types=1);

namespace ResepKita\Service;

use PDO;
use ResepKita\Core\Request;

/** Memvalidasi isi form resep (aturan sama dengan validasi jQuery di frontend). */
final class RecipeValidator
{
    public const DIFFICULTIES = ['mudah', 'sedang', 'sulit'];
    public const MAX_ROWS = 20;

    public function __construct(private PDO $pdo)
    {
    }

    /** @return array{0: array, 1: array} [data bersih, daftar galat per field] */
    public function validate(array $in): array
    {
        $e = [];
        $d = [
            'title'       => Request::text($in, 'title', 150),
            'category_id' => Request::integer($in, 'category_id'),
            'difficulty'  => Request::text($in, 'difficulty', 20),
            'description' => Request::text($in, 'description', 2000),
            'servings'    => Request::integer($in, 'servings'),
            'cook_time'   => Request::integer($in, 'cook_time'),
        ];

        if (mb_strlen($d['title']) < 5) { $e['title'] = 'Judul minimal 5 karakter.'; }
        $st = $this->pdo->prepare('SELECT 1 FROM categories WHERE id = ?');
        $st->execute([$d['category_id']]);
        if (!$st->fetchColumn()) { $e['category_id'] = 'Pilih kategori resep.'; }
        if (!in_array($d['difficulty'], self::DIFFICULTIES, true)) { $e['difficulty'] = 'Pilih tingkat kesulitan.'; }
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
        if (count($d['ingredients']) > self::MAX_ROWS) { $e['ingredients'] = 'Maksimal ' . self::MAX_ROWS . ' bahan.'; }

        $d['steps'] = [];
        foreach ((array) ($in['instruction'] ?? []) as $step) {
            $step = is_string($step) ? trim($step) : '';
            if (mb_strlen($step) < 10) { $e['steps'] = 'Setiap langkah minimal 10 karakter.'; break; }
            $d['steps'][] = $step;
        }
        if (!$d['steps'] && !isset($e['steps'])) { $e['steps'] = 'Tambahkan minimal satu langkah.'; }
        if (count($d['steps']) > self::MAX_ROWS) { $e['steps'] = 'Maksimal ' . self::MAX_ROWS . ' langkah.'; }

        return [$d, $e];
    }
}