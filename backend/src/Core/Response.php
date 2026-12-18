<?php
declare(strict_types=1);

namespace ResepKita\Core;

/** Membentuk respons JSON standar API: {success: true/false, ...}. */
final class Response
{
    public static function json(array $data, int $code = 200): never
    {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** Respons galat: {success:false, message, errors:{field: pesan}} */
    public static function fail(string $message, int $code = 400, array $errors = []): never
    {
        self::json(['success' => false, 'message' => $message, 'errors' => (object) $errors], $code);
    }
}