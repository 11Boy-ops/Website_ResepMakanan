<?php
declare(strict_types=1);

namespace ResepKita\Repository;

use PDO;
use ResepKita\Core\Format;
use ResepKita\Service\ImageUploader;
use Throwable;

/** Akses data resep: query dasar, pencarian, moderasi, penyimpanan, serta bahan dan langkahnya. */
final class RecipeRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /* ---------- Query dasar dan pembentukan respons ---------- */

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

    /** Membentuk respons untuk banyak baris sekaligus. */
    public static function shapeAll(array $rows): array
    {
        return array_map([self::class, 'shape'], $rows);
    }

    /* ---------- Membaca ---------- */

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

    /**
     * Pencarian publik: hanya resep berstatus disetujui.
     * $sort: rating | time | newest | popular. $difficulty dan $q boleh kosong; $categoryId dan $maxTime 0 berarti tanpa batas.
     */
    public function searchApproved(string $q, int $categoryId, int $maxTime, string $difficulty, string $sort, int $limit): array
    {
        $where = ["r.status = 'disetujui'"];
        $args = [];
        if ($q !== '') {
            $kw = self::likePattern($q);
            $where[] = "(r.title LIKE ? ESCAPE '|' OR EXISTS (SELECT 1 FROM recipe_ingredients i
                         WHERE i.recipe_id = r.id AND i.ingredient_name LIKE ? ESCAPE '|'))";
            array_push($args, $kw, $kw);
        }
        if ($categoryId > 0)   { $where[] = 'r.category_id = ?'; $args[] = $categoryId; }
        if ($maxTime > 0)      { $where[] = 'r.cook_time <= ?';  $args[] = $maxTime; }
        if ($difficulty !== '') { $where[] = 'r.difficulty = ?';  $args[] = $difficulty; }

        $order = match ($sort) {
            'time'    => 'r.cook_time ASC, rating DESC',
            'newest'  => 'r.created_at DESC',
            // Untuk "Resep Pilihan": rating dirata-ratakan dengan nilai awal agar 1 ulasan saja tidak langsung menang.
            'popular' => '((SELECT COALESCE(SUM(v.rating), 0) FROM reviews v WHERE v.recipe_id = r.id) + 10.5) / (rating_count + 3) DESC, r.created_at DESC',
            default   => 'rating DESC, rating_count DESC, r.created_at DESC',
        };
        $limit = max(1, $limit);

        $st = $this->pdo->prepare(self::selectSql() . 'WHERE ' . implode(' AND ', $where) . " ORDER BY $order LIMIT $limit");
        $st->execute($args);
        return $st->fetchAll();
    }

    /** Semua resep untuk moderasi admin. $status kosong berarti semua status. */
    public function listForModeration(string $q, string $status): array
    {
        $where = [];
        $args = [];
        if ($q !== '') {
            $kw = self::likePattern($q);
            $where[] = "(r.title LIKE ? ESCAPE '|' OR u.full_name LIKE ? ESCAPE '|')";
            array_push($args, $kw, $kw);
        }
        if ($status !== '') {
            $where[] = 'r.status = ?';
            $args[] = $status;
        }
        $sql = self::selectSql() . ($where ? 'WHERE ' . implode(' AND ', $where) . ' ' : '') . 'ORDER BY r.created_at DESC, r.id DESC';
        $st = $this->pdo->prepare($sql);
        $st->execute($args);
        return $st->fetchAll();
    }

    /** Resep milik satu pengguna (semua status), terbaru dulu. */
    public function byUser(int $userId): array
    {
        $st = $this->pdo->prepare(self::selectSql() . 'WHERE r.user_id = ? ORDER BY r.created_at DESC, r.id DESC');
        $st->execute([$userId]);
        return $st->fetchAll();
    }

    /** Resep terbaru (semua status), untuk dashboard admin. */
    public function latest(int $limit): array
    {
        return $this->pdo->query(self::selectSql() . 'ORDER BY r.created_at DESC, r.id DESC LIMIT ' . max(1, $limit))->fetchAll();
    }

    /** Jumlah resep per status beserta total. */
    public function countByStatus(): array
    {
        $counts = ['total' => 0, 'pending' => 0, 'disetujui' => 0, 'ditolak' => 0];
        foreach ($this->pdo->query('SELECT status, COUNT(*) n FROM recipes GROUP BY status')->fetchAll() as $r) {
            $counts[$r['status']] = (int) $r['n'];
            $counts['total'] += (int) $r['n'];
        }
        return $counts;
    }

    public function countByUser(int $userId): int
    {
        $st = $this->pdo->prepare('SELECT COUNT(*) FROM recipes WHERE user_id = ?');
        $st->execute([$userId]);
        return (int) $st->fetchColumn();
    }

    /** Nama file foto semua resep milik seorang pengguna (untuk dibersihkan saat akun dihapus). */
    public function photosByUser(int $userId): array
    {
        $st = $this->pdo->prepare('SELECT photo FROM recipes WHERE user_id = ?');
        $st->execute([$userId]);
        return array_column($st->fetchAll(), 'photo');
    }

    /* ---------- Menulis ---------- */

    /**
     * Menyimpan resep baru, atau memperbarui $existing, beserta bahan dan langkahnya dalam satu transaksi.
     * Resep selalu kembali berstatus pending. Foto lama dipertahankan bila $newPhoto kosong.
     * Mengembalikan id resep; melempar exception (dan membatalkan transaksi) bila gagal.
     */
    public function save(int $userId, array $data, string $newPhoto, ?array $existing = null): int
    {
        try {
            $this->pdo->beginTransaction();
            if ($existing) {
                $this->pdo->prepare("UPDATE recipes SET category_id = ?, title = ?, description = ?, photo = ?, servings = ?, cook_time = ?,
                               difficulty = ?, status = 'pending', rejection_note = NULL, approved_by = NULL WHERE id = ?")
                    ->execute([$data['category_id'], $data['title'], $data['description'], $newPhoto ?: $existing['photo'],
                               $data['servings'], $data['cook_time'], $data['difficulty'], $existing['id']]);
                $recipeId = (int) $existing['id'];
            } else {
                $this->pdo->prepare("INSERT INTO recipes (user_id, category_id, title, description, photo, servings, cook_time, difficulty, status)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')")
                    ->execute([$userId, $data['category_id'], $data['title'], $data['description'], $newPhoto,
                               $data['servings'], $data['cook_time'], $data['difficulty']]);
                $recipeId = (int) $this->pdo->lastInsertId();
            }
            $this->replaceChildren($recipeId, $data['ingredients'], $data['steps']);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
        return $recipeId;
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

    public function approve(int $id, int $adminId): void
    {
        $this->pdo->prepare("UPDATE recipes SET status = 'disetujui', rejection_note = NULL, approved_by = ? WHERE id = ?")
            ->execute([$adminId, $id]);
    }

    public function reject(int $id, string $note, int $adminId): void
    {
        $this->pdo->prepare("UPDATE recipes SET status = 'ditolak', rejection_note = ?, approved_by = ? WHERE id = ?")
            ->execute([$note, $adminId, $id]);
    }

    /** Menghapus resep; bahan, langkah, ulasan, dan favoritnya ikut terhapus (ON DELETE CASCADE). */
    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM recipes WHERE id = ?')->execute([$id]);
    }

    /** Pola LIKE aman: karakter khusus (| % _) di-escape, dengan | sebagai karakter escape. */
    private static function likePattern(string $q): string
    {
        return '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], mb_substr($q, 0, 100)) . '%';
    }
}
