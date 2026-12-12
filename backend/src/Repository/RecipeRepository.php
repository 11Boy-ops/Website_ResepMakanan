<?php
declare(strict_types=1);

namespace ResepKita\Repository;

use PDO;
use ResepKita\Core\Format;
use ResepKita\Service\ImageUploader;

/** Akses data resep: query dasar, pembentukan respons, bahan, dan langkah. */
final class RecipeRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** SELECT dasar resep + kategori, penulis, rating rata-rata, dan jumlah ulasan (tanpa GROUP BY). */
    public static function selectSql(): string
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

    public static function shape(array $r): array
    {
        return [
            'id'             => (int) $r['id'],
            'title'          => $r['title'],
            'description'    => $r['description'],
            'category_id'    => (int) $r['category_id'],
            'category_name'  => $r['category_name'],
            'image'          => ImageUploader::url('recipes', $r['photo']),
            'servings'       => (int) $r['servings'],
            'cook_time'      => (int) $r['cook_time'],
            'difficulty'     => $r['difficulty'],
            'rating'         => (float) $r['rating'],
            'rating_count'   => (int) $r['rating_count'],
            'status'         => $r['status'],
            'rejection_note' => $r['rejection_note'],
            'author'         => $r['author'],
            'created_at'     => Format::isoDate($r['created_at']),
        ];
    }

    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare(self::selectSql() . 'WHERE r.id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function ingredients(int $recipeId): array
    {
        $st = $this->pdo->prepare('SELECT ingredient_name AS name, quantity FROM recipe_ingredients WHERE recipe_id = ? ORDER BY id');
        $st->execute([$recipeId]);
        return $st->fetchAll();
    }

    public function steps(int $recipeId): array
    {
        $st = $this->pdo->prepare('SELECT instruction FROM recipe_steps WHERE recipe_id = ? ORDER BY step_number');
        $st->execute([$recipeId]);
        return array_column($st->fetchAll(), 'instruction');
    }

    /** Mengganti seluruh bahan dan langkah sebuah resep (dipanggil di dalam transaksi). */
    public function replaceChildren(int $recipeId, array $ingredients, array $steps): void
    {
        $this->pdo->prepare('DELETE FROM recipe_ingredients WHERE recipe_id = ?')->execute([$recipeId]);
        $this->pdo->prepare('DELETE FROM recipe_steps WHERE recipe_id = ?')->execute([$recipeId]);
        $si = $this->pdo->prepare('INSERT INTO recipe_ingredients (recipe_id, ingredient_name, quantity) VALUES (?, ?, ?)');
        foreach ($ingredients as $row) {
            $si->execute([$recipeId, $row['name'], $row['quantity']]);
        }
        $ss = $this->pdo->prepare('INSERT INTO recipe_steps (recipe_id, step_number, instruction) VALUES (?, ?, ?)');
        foreach ($steps as $n => $text) {
            $ss->execute([$recipeId, $n + 1, $text]);
        }
    }
}