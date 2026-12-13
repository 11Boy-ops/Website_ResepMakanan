<?php
declare(strict_types=1);

namespace ResepKita\Core;

use ResepKita\Repository\UserRepository;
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
                self::$cache = (new UserRepository(Database::connection()))->findWithRole((int) $_SESSION['user_id']);
                if (!self::$cache) {
                    unset($_SESSION['user_id']);
                }
            }
        }
        return self::$cache;
    }

    /** Memulai sesi login untuk pengguna tertentu (session id diganti untuk mencegah session fixation). */
    public static function startSession(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        self::$cache = false;
    }

    /** Mengakhiri sesi dan menghapus cookie sesi. */
    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        session_destroy();
        self::$cache = false;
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
