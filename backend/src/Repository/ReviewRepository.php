<?php
declare(strict_types=1);

namespace ResepKita\Repository;

use PDO;
use ResepKita\Core\Format;
use ResepKita\Service\ImageUploader;

/** Akses data rating dan ulasan resep. */
final class ReviewRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** Ulasan sebuah resep, terbaru lebih dulu. $viewerId dipakai untuk menandai ulasan milik pembaca ("mine"). */
    public function forRecipe(int $recipeId, ?int $viewerId): array
    {
        $st = $this->pdo->prepare(
            'SELECT v.id, v.user_id, v.rating, v.comment, v.created_at, u.full_name, u.photo
             FROM reviews v JOIN users u ON u.id = v.user_id WHERE v.recipe_id = ? ORDER BY v.created_at DESC'
        );
        $st->execute([$recipeId]);
        return array_map(fn (array $v) => [
            'id'         => (int) $v['id'],
            'author'     => $v['full_name'],
            'avatar'     => $v['photo'] ? ImageUploader::url('profiles', $v['photo']) : null,
            'rating'     => (int) $v['rating'],
            'comment'    => $v['comment'],
            'created_at' => Format::isoDate($v['created_at']),
            'mine'       => $viewerId !== null && $viewerId === (int) $v['user_id'],
        ], $st->fetchAll());
    }

    /** Semua ulasan untuk panel admin. */
    public function listAll(): array
    {
        $rows = $this->pdo->query(
            'SELECT v.id, v.rating, v.comment, v.created_at, u.full_name AS author, u.photo, r.title AS recipe_title
             FROM reviews v JOIN users u ON u.id = v.user_id JOIN recipes r ON r.id = v.recipe_id
             ORDER BY v.created_at DESC, v.id DESC'
        )->fetchAll();
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['rating'] = (int) $r['rating'];
            $r['created_at'] = Format::isoDate($r['created_at']);
            $r['avatar'] = $r['photo'] ? ImageUploader::url('profiles', $r['photo']) : null;
            unset($r['photo']);
        }
        return $rows;
    }

    /** Satu pengguna satu ulasan per resep: mengirim lagi memperbarui ulasan sebelumnya. */
    public function save(int $userId, int $recipeId, int $rating, ?string $comment): void
    {
        $this->pdo->prepare(
            'INSERT INTO reviews (user_id, recipe_id, rating, comment) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), created_at = CURRENT_TIMESTAMP'
        )->execute([$userId, $recipeId, $rating, $comment]);
    }

    /** Mengembalikan true bila ada ulasan yang terhapus. */
    public function delete(int $id): bool
    {
        $st = $this->pdo->prepare('DELETE FROM reviews WHERE id = ?');
        $st->execute([$id]);
        return $st->rowCount() > 0;
    }
}
