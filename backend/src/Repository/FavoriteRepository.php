<?php
declare(strict_types=1);

namespace ResepKita\Repository;

use PDO;

/** Akses data resep favorit pengguna. */
final class FavoriteRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** Baris resep favorit (format RecipeRepository::selectSql) yang masih disetujui, terbaru disimpan lebih dulu. */
    public function recipesOf(int $userId): array
    {
        $st = $this->pdo->prepare(
            RecipeRepository::selectSql() . "JOIN favorites f ON f.recipe_id = r.id
             WHERE f.user_id = ? AND r.status = 'disetujui' ORDER BY f.created_at DESC"
        );
        $st->execute([$userId]);
        return $st->fetchAll();
    }

    public function isFavorite(int $userId, int $recipeId): bool
    {
        $st = $this->pdo->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND recipe_id = ?');
        $st->execute([$userId, $recipeId]);
        return (bool) $st->fetchColumn();
    }

    /** Menghapus dari favorit bila sudah ada, menambahkan bila belum. Mengembalikan status favorit yang baru. */
    public function toggle(int $userId, int $recipeId): bool
    {
        $del = $this->pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND recipe_id = ?');
        $del->execute([$userId, $recipeId]);
        if ($del->rowCount() > 0) {
            return false;
        }
        $this->pdo->prepare('INSERT IGNORE INTO favorites (user_id, recipe_id) VALUES (?, ?)')->execute([$userId, $recipeId]);
        return true;
    }

    public function countByUser(int $userId): int
    {
        $st = $this->pdo->prepare('SELECT COUNT(*) FROM favorites WHERE user_id = ?');
        $st->execute([$userId]);
        return (int) $st->fetchColumn();
    }
}
