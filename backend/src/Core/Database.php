<?php
declare(strict_types=1);

namespace ResepKita\Core;

use PDO;
use PDOException;

/** Koneksi PDO tunggal (singleton) ke MySQL, memakai backend/config/database.php. */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $c = require __DIR__ . '/../../config/database.php';
            $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset={$c['charset']}";
            try {
                $pdo = new PDO($dsn, $c['user'], $c['pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                error_log('[ResepKita] Koneksi DB gagal: ' . $e->getMessage());
                Response::fail('Tidak dapat terhubung ke database. Pastikan MySQL menyala dan database "resepkita" sudah diimpor.', 500);
            }
            $pdo->exec("SET time_zone = '+07:00'");
            self::$pdo = $pdo;
        }
        return self::$pdo;
    }
}