<?php
declare(strict_types=1);

namespace ResepKita\Core;

/** Membaca dan memvalidasi permintaan HTTP yang masuk. */
final class Request
{
    private static ?array $data = null;

    /**
     * Metode selain GET wajib membawa header X-Requested-With (otomatis ditambahkan jQuery).
     * Browser tidak mengizinkan situs lain mengirim header ini tanpa izin, jadi ini menahan CSRF.
     */
    public static function requireMethod(string ...$allowed): string
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, $allowed, true)) {
            Response::fail('Metode permintaan tidak diizinkan.', 405);
        }
        if ($method !== 'GET' && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
            Response::fail('Permintaan tidak valid.', 403);
        }
        return $method;
    }

    /** Isi permintaan: JSON (application/json) atau form biasa / multipart. */
    public static function input(): array
    {
        if (self::$data === null) {
            $type = $_SERVER['CONTENT_TYPE'] ?? '';
            if (stripos($type, 'application/json') !== false) {
                $decoded = json_decode(file_get_contents('php://input') ?: '', true);
                self::$data = is_array($decoded) ? $decoded : [];
            } else {
                self::$data = $_POST;
            }
        }
        return self::$data;
    }

    public static function text(array $src, string $key, int $max = 0): string
    {
        $v = $src[$key] ?? '';
        $v = is_string($v) ? trim($v) : '';
        return $max > 0 ? mb_substr($v, 0, $max) : $v;
    }

    public static function integer(array $src, string $key, int $default = 0): int
    {
        return isset($src[$key]) && is_numeric($src[$key]) ? (int) $src[$key] : $default;
    }
}