<?php
declare(strict_types=1);

namespace ResepKita\Core;

use ResepKita\Service\ImageUploader;

/** Autentikasi berbasis session dan pemeriksaan peran (role). */
final class Auth
{
    private static mixed $cache = false;

    public static function currentUser(): ?array
    {
        if (self::$cache === false) {
            self::$cache = null;
            if (!empty($_SESSION['user_id'])) {
                $st = Database::connection()->prepare(
                    'SELECT u.id, u.full_name, u.username, u.email, u.photo, u.created_at, r.role_name AS role
                     FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?'
                );
                $st->execute([$_SESSION['user_id']]);
                self::$cache = $st->fetch() ?: null;
                if (!self::$cache) {
                    unset($_SESSION['user_id']);
                }
            }
        }
        return self::$cache;
    }

    public static function requireLogin(): array
    {
        return self::currentUser() ?? Response::fail('Silakan masuk terlebih dahulu.', 401);
    }

    public static function requireAdmin(): array
    {
        $u = self::requireLogin();
        if ($u['role'] !== 'admin') {
            Response::fail('Hanya admin yang dapat mengakses fitur ini.', 403);
        }
        return $u;
    }

    /** Bentuk data pengguna yang aman dikirim ke browser (tanpa hash kata sandi). */
    public static function publicUser(array $u): array
    {
        return [
            'id'        => (int) $u['id'],
            'full_name' => $u['full_name'],
            'username'  => $u['username'],
            'email'     => $u['email'],
            'role'      => $u['role'],
            'photo'     => $u['photo'] ? ImageUploader::url('profiles', $u['photo']) : null,
        ];
    }
}