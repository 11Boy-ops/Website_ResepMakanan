<?php
/**
 * Dimuat di awal setiap endpoint API: header JSON, session, koneksi PDO,
 * dan fungsi bantu (respons, validasi, autentikasi, peran, foto).
 */
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';   // autoload Composer (kelas di backend/src)

use ResepKita\Core\{Auth, Database, Format, Request, Response};
use ResepKita\Service\ImageUploader;

date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', '0');   // galat PHP dicatat di log, tidak dicetak agar JSON tidak rusak
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

/* ---------- Penanganan galat ---------- */

set_exception_handler(function (Throwable $e): void {
    error_log('[ResepKita] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    $dev = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    Response::fail('Terjadi kesalahan pada server.' . ($dev ? ' (' . $e->getMessage() . ')' : ''), 500);
});

/* ---------- Session ---------- */

session_name('resepkita_sid');
session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();

/* ---------- Lapisan kompatibilitas ----------
 * Fungsi-fungsi lama di bawah ini hanya meneruskan panggilan ke kelas di backend/src,
 * sehingga endpoint yang belum dialihkan ke kelas tetap berjalan tanpa perubahan.
 */

function json_out(array $data, int $code = 200): never { Response::json($data, $code); }
function fail(string $message, int $code = 400, array $errors = []): never { Response::fail($message, $code, $errors); }
function db(): PDO { return Database::connection(); }
function require_method(string ...$allowed): string { return Request::requireMethod(...$allowed); }
function input(): array { return Request::input(); }
function str_in(array $src, string $key, int $max = 0): string { return Request::text($src, $key, $max); }
function int_in(array $src, string $key, int $default = 0): int { return Request::integer($src, $key, $default); }
function current_user(): ?array { return Auth::currentUser(); }
function require_login(): array { return Auth::requireLogin(); }
function require_admin(): array { return Auth::requireAdmin(); }
function public_user(array $u): array { return Auth::publicUser($u); }
function upload_url(string $folder, ?string $file): string { return ImageUploader::url($folder, $file); }
function store_uploaded_image(string $field, string $folder, string $errorKey = 'photo'): string { return ImageUploader::store($field, $folder, $errorKey); }
function delete_uploaded_image(string $folder, ?string $file): void { ImageUploader::delete($folder, $file); }
function iso_date(?string $dt): ?string { return Format::isoDate($dt); }