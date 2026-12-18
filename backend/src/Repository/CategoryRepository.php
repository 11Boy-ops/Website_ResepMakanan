<?php
declare(strict_types=1);

namespace ResepKita\Repository;

use PDO;

/** Akses data kategori resep. */
final class CategoryRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** Daftar publik: recipe_count hanya menghitung resep yang sudah disetujui. */
    public function listWithApprovedCount(): array
    {
        return $this->withCounts(
            "SELECT c.id, c.category_name AS name, c.description,
                    (SELECT COUNT(*) FROM recipes r WHERE r.category_id = c.id AND r.status = 'disetujui') AS recipe_count
             FROM categories c ORDER BY c.id"
        );
    }

    /** Daftar admin: recipe_count menghitung resep semua status. */
    public function listWithTotalCount(): array
    {
        return $this->withCounts(
            'SELECT c.id, c.category_name AS name, c.description,
                    (SELECT COUNT(*) FROM recipes r WHERE r.category_id = c.id) AS recipe_count
             FROM categories c ORDER BY c.id'
        );
    }

    /** Nama kategori dan jumlah resep yang memakainya (kunci "category_name" dan "n"), atau null. */
    public function findWithCount(int $id): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT category_name, (SELECT COUNT(*) FROM recipes WHERE category_id = c.id) AS n FROM categories c WHERE id = ?'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function nameTaken(string $name, int $exceptId): bool
    {
        $st = $this->pdo->prepare('SELECT 1 FROM categories WHERE category_name = ? AND id <> ?');
        $st->execute([$name, $exceptId]);
        return (bool) $st->fetchColumn();
    }

    public function exists(int $id): bool
    {
        $st = $this->pdo->prepare('SELECT 1 FROM categories WHERE id = ?');
        $st->execute([$id]);
        return (bool) $st->fetchColumn();
    }

    public function create(string $name, string $description): int
    {
        $this->pdo->prepare('INSERT INTO categories (category_name, description) VALUES (?, ?)')->execute([$name, $description]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $name, string $description): void
    {
        $this->pdo->prepare('UPDATE categories SET category_name = ?, description = ? WHERE id = ?')->execute([$name, $description, $id]);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    }

    private function withCounts(string $sql): array
    {
        $rows = $this->pdo->query($sql)->fetchAll();
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['recipe_count'] = (int) $r['recipe_count'];
        }
        return $rows;
    }
}
