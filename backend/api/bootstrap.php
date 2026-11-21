<?php
/**
 * Dimuat di awal setiap endpoint API: header JSON, session, koneksi PDO,
 * dan fungsi bantu (respons, validasi, autentikasi, peran, foto).
 */
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', '0');   // galat PHP dicatat di log, tidak dicetak agar JSON tidak rusak
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

const UPLOAD_MAX_BYTES = 2 * 1024 * 1024;
const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

/* ---------- Respons ---------- */

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Respons galat: {success:false, message, errors:{field: pesan}} */
function fail(string $message, int $code = 400, array $errors = []): never
{
    json_out(['success' => false, 'message' => $message, 'errors' => (object) $errors], $code);
}

set_exception_handler(function (Throwable $e): void {
    error_log('[ResepKita] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    $dev = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    fail('Terjadi kesalahan pada server.' . ($dev ? ' (' . $e->getMessage() . ')' : ''), 500);
});

/* ---------- Session ---------- */

session_name('resepkita_sid');
session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();

/* ---------- Database ---------- */

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = require __DIR__ . '/../config/database.php';
        $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset={$c['charset']}";
        try {
            $pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            error_log('[ResepKita] Koneksi DB gagal: ' . $e->getMessage());
            fail('Tidak dapat terhubung ke database. Pastikan MySQL menyala dan database "resepkita" sudah diimpor.', 500);
        }
        $pdo->exec("SET time_zone = '+07:00'");
    }
    return $pdo;
}

/* ---------- Request ---------- */

/**
 * Metode selain GET wajib membawa header X-Requested-With (otomatis ditambahkan jQuery).
 * Browser tidak mengizinkan situs lain mengirim header ini tanpa izin, jadi ini menahan CSRF.
 */
function require_method(string ...$allowed): string
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, $allowed, true)) {
        fail('Metode permintaan tidak diizinkan.', 405);
    }
    if ($method !== 'GET' && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
        fail('Permintaan tidak valid.', 403);
    }
    return $method;
}

/** Isi permintaan: JSON (application/json) atau form biasa / multipart. */
function input(): array
{
    static $data = null;
    if ($data === null) {
        $type = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($type, 'application/json') !== false) {
            $decoded = json_decode(file_get_contents('php://input') ?: '', true);
            $data = is_array($decoded) ? $decoded : [];
        } else {
            $data = $_POST;
        }
    }
    return $data;
}

function str_in(array $src, string $key, int $max = 0): string
{
    $v = $src[$key] ?? '';
    $v = is_string($v) ? trim($v) : '';
    return $max > 0 ? mb_substr($v, 0, $max) : $v;
}

function int_in(array $src, string $key, int $default = 0): int
{
    return isset($src[$key]) && is_numeric($src[$key]) ? (int) $src[$key] : $default;
}

/* ---------- Autentikasi ---------- */

function current_user(): ?array
{
    static $cache = false;
    if ($cache === false) {
        $cache = null;
        if (!empty($_SESSION['user_id'])) {
            $st = db()->prepare('SELECT u.id, u.full_name, u.username, u.email, u.photo, u.created_at, r.role_name AS role
                                 FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?');
            $st->execute([$_SESSION['user_id']]);
            $cache = $st->fetch() ?: null;
            if (!$cache) { unset($_SESSION['user_id']); }
        }
    }
    return $cache;
}

function require_login(): array
{
    return current_user() ?? fail('Silakan masuk terlebih dahulu.', 401);
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') { fail('Hanya admin yang dapat mengakses fitur ini.', 403); }
    return $u;
}

/** Bentuk data pengguna yang aman dikirim ke browser (tanpa hash kata sandi). */
function public_user(array $u): array
{
    return [
        'id'        => (int) $u['id'],
        'full_name' => $u['full_name'],
        'username'  => $u['username'],
        'email'     => $u['email'],
        'role'      => $u['role'],
        'photo'     => $u['photo'] ? upload_url('profiles', $u['photo']) : null,
    ];
}

/* ---------- Foto unggahan ---------- */

/** Alamat URL (relatif terhadap root server) ke folder backend/, dihitung dari lokasi skrip. */
function backend_url(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $dir = preg_replace('#/api(/admin)?$#', '', $dir);
    return rtrim($dir, '/');
}

function upload_url(string $folder, ?string $file): string
{
    if (!$file || !preg_match('/^[A-Za-z0-9._-]+$/', $file)) {
        return backend_url() . '/uploads/recipes/placeholder.svg';
    }
    return backend_url() . '/uploads/' . $folder . '/' . $file;
}

/**
 * Memvalidasi dan menyimpan foto dari $_FILES[$field].
 * Jenis file dicek dari isinya (bukan dari nama), nama file diacak.
 * Mengembalikan nama file baru, atau string kosong jika tidak ada file diunggah.
 * Jika tidak valid, pesan galat dilempar lewat fail().
 */
function store_uploaded_image(string $field, string $folder, string $errorKey = 'photo'): string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    $f = $_FILES[$field];
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > UPLOAD_MAX_BYTES) {
        fail('Foto tidak valid.', 422, [$errorKey => 'Ukuran foto maksimal 2 MB.']);
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        fail('Foto gagal diunggah.', 422, [$errorKey => 'Foto gagal diunggah. Coba lagi.']);
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset(IMAGE_TYPES[$mime]) || @getimagesize($f['tmp_name']) === false) {
        fail('Foto tidak valid.', 422, [$errorKey => 'Format foto harus JPG, PNG, atau WEBP.']);
    }
    $name = bin2hex(random_bytes(10)) . '.' . IMAGE_TYPES[$mime];
    $dir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($dir)) { mkdir($dir, 0775, true); }
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
        fail('Foto gagal disimpan di server.', 500);
    }
    return $name;
}

/** Menghapus file foto lama; placeholder dan foto bawaan seed (svg) tidak ikut dihapus. */
function delete_uploaded_image(string $folder, ?string $file): void
{
    if ($file && preg_match('/^[a-f0-9]{20}\.(jpg|png|webp)$/', $file)) {
        @unlink(__DIR__ . '/../uploads/' . $folder . '/' . $file);
    }
}

function iso_date(?string $dt): ?string
{
    return $dt ? str_replace(' ', 'T', $dt) : null;
}
