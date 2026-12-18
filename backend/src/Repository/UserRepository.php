<?php
declare(strict_types=1);

namespace ResepKita\Repository;

use PDO;
use ResepKita\Core\Format;
use ResepKita\Service\ImageUploader;

/** Akses data pengguna: akun, peran (roles), profil, dan daftar untuk admin. */
final class UserRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** Pengguna beserta nama perannya, atau null bila tidak ada. */
    public function findWithRole(int $id): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT u.id, u.full_name, u.username, u.email, u.photo, u.created_at, r.role_name AS role
             FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Data untuk login: cocokkan username atau email. */
    public function findForLogin(string $login): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT u.id, u.password, r.role_name AS role FROM users u
             JOIN roles r ON r.id = u.role_id WHERE u.username = ? OR u.email = ? LIMIT 1'
        );
        $st->execute([$login, $login]);
        return $st->fetch() ?: null;
    }

    public function updatePasswordHash(int $id, string $hash): void
    {
        $this->pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hash, $id]);
    }

    /** Baris yang username atau emailnya sudah dipakai (untuk validasi pendaftaran). */
    public function findDuplicates(string $username, string $email): array
    {
        $st = $this->pdo->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
        $st->execute([$username, $email]);
        return $st->fetchAll();
    }

    /** Membuat akun berperan member; mengembalikan id baru. Melempar PDOException (kode 23000) bila duplikat. */
    public function createMember(string $fullName, string $username, string $email, string $passwordHash): int
    {
        $this->pdo->prepare(
            'INSERT INTO users (role_id, full_name, username, email, password)
             VALUES ((SELECT id FROM roles WHERE role_name = ?), ?, ?, ?, ?)'
        )->execute(['member', $fullName, $username, $email, $passwordHash]);
        return (int) $this->pdo->lastInsertId();
    }

    public function emailUsedByOther(string $email, int $exceptId): bool
    {
        $st = $this->pdo->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
        $st->execute([$email, $exceptId]);
        return (bool) $st->fetchColumn();
    }

    public function passwordHash(int $id): string
    {
        $st = $this->pdo->prepare('SELECT password FROM users WHERE id = ?');
        $st->execute([$id]);
        return (string) $st->fetchColumn();
    }

    /** Memperbarui profil; $passwordHash dan $photo hanya diubah bila tidak null. */
    public function updateProfile(int $id, string $fullName, string $email, ?string $passwordHash, ?string $photo): void
    {
        $sets = ['full_name = ?', 'email = ?'];
        $args = [$fullName, $email];
        if ($passwordHash !== null) { $sets[] = 'password = ?'; $args[] = $passwordHash; }
        if ($photo !== null)        { $sets[] = 'photo = ?';    $args[] = $photo; }
        $args[] = $id;
        $this->pdo->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($args);
    }

    public function countAll(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    /** Daftar semua pengguna untuk panel admin (foto diubah menjadi URL avatar). */
    public function listForAdmin(): array
    {
        $rows = $this->pdo->query(
            'SELECT u.id, u.full_name, u.username, u.email, u.photo, u.created_at, r.role_name AS role,
                    (SELECT COUNT(*) FROM recipes x WHERE x.user_id = u.id) AS recipe_count
             FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.id'
        )->fetchAll();
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['recipe_count'] = (int) $r['recipe_count'];
            $r['created_at'] = Format::isoDate($r['created_at']);
            $r['avatar'] = $r['photo'] ? ImageUploader::url('profiles', $r['photo']) : null;
            unset($r['photo']);
        }
        return $rows;
    }

    /** Hanya id dan nama file foto (untuk pemeriksaan sebelum ubah peran atau hapus). */
    public function findBasic(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT id, photo FROM users WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function setRole(int $id, string $role): void
    {
        $this->pdo->prepare('UPDATE users SET role_id = (SELECT id FROM roles WHERE role_name = ?) WHERE id = ?')
            ->execute([$role, $id]);
    }

    /** Menghapus akun; resep, ulasan, dan favoritnya ikut terhapus lewat ON DELETE CASCADE. */
    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    }
}
