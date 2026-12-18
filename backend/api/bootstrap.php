<?php
/**
 * Dimuat di awal setiap endpoint API: autoload Composer, header JSON, penanganan galat, dan session.
 * Logika aplikasi ada di class pada backend/src (Core, Repository, Service).
 */
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';   // autoload Composer (kelas di backend/src)

use ResepKita\Core\Response;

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
