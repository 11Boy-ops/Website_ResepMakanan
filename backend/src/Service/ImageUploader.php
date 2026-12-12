<?php
declare(strict_types=1);

namespace ResepKita\Service;

use finfo;
use ResepKita\Core\Response;

/** Validasi, penyimpanan, dan penghapusan foto unggahan (resep dan profil). */
final class ImageUploader
{
    public const MAX_BYTES = 2 * 1024 * 1024;
    public const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** Alamat URL (relatif terhadap root server) ke folder backend/, dihitung dari lokasi skrip. */
    public static function backendUrl(): string
    {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        $dir = preg_replace('#/api(/admin)?$#', '', $dir);
        return rtrim($dir, '/');
    }

    public static function url(string $folder, ?string $file): string
    {
        if (!$file || !preg_match('/^[A-Za-z0-9._-]+$/', $file)) {
            return self::backendUrl() . '/uploads/recipes/placeholder.svg';
        }
        return self::backendUrl() . '/uploads/' . $folder . '/' . $file;
    }

    /**
     * Memvalidasi dan menyimpan foto dari $_FILES[$field].
     * Jenis file dicek dari isinya (bukan dari nama), nama file diacak.
     * Mengembalikan nama file baru, atau string kosong jika tidak ada file diunggah.
     */
    public static function store(string $field, string $folder, string $errorKey = 'photo'): string
    {
        if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return '';
        }
        $f = $_FILES[$field];
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > self::MAX_BYTES) {
            Response::fail('Foto tidak valid.', 422, [$errorKey => 'Ukuran foto maksimal 2 MB.']);
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            Response::fail('Foto gagal diunggah.', 422, [$errorKey => 'Foto gagal diunggah. Coba lagi.']);
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(self::TYPES[$mime]) || @getimagesize($f['tmp_name']) === false) {
            Response::fail('Foto tidak valid.', 422, [$errorKey => 'Format foto harus JPG, PNG, atau WEBP.']);
        }
        $name = bin2hex(random_bytes(10)) . '.' . self::TYPES[$mime];
        $dir = __DIR__ . '/../../uploads/' . $folder;
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
            Response::fail('Foto gagal disimpan di server.', 500);
        }
        return $name;
    }

    /** Menghapus file foto lama; placeholder dan foto bawaan seed (svg) tidak ikut dihapus. */
    public static function delete(string $folder, ?string $file): void
    {
        if ($file && preg_match('/^[a-f0-9]{20}\.(jpg|png|webp)$/', $file)) {
            @unlink(__DIR__ . '/../../uploads/' . $folder . '/' . $file);
        }
    }
}