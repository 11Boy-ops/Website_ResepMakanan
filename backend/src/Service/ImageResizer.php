<?php
declare(strict_types=1);

namespace ResepKita\Service;

/** Memperkecil foto agar hemat bandwidth (dipakai untuk foto profil yang tampil sebagai avatar kecil). */
final class ImageResizer
{
    /**
     * Memperkecil gambar di $path sehingga sisi terpanjangnya tidak melebihi $maxSide piksel.
     * Mengembalikan true bila file diperkecil. File asli dibiarkan (false) bila ekstensi GD tidak ada,
     * gambar sudah cukup kecil, atau orientasi EXIF JPEG tidak bisa dibaca (agar foto tidak berputar).
     */
    public static function shrink(string $path, int $maxSide = 256): bool
    {
        if (!extension_loaded('gd')) {
            return false;
        }
        $info = @getimagesize($path);
        if ($info === false) {
            return false;
        }
        [$w, $h, $type] = $info;
        if (max($w, $h) <= $maxSide) {
            return false;
        }

        $src = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG  => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default        => false,
        };
        if (!$src) {
            return false;
        }

        // Menyimpan ulang menghapus data EXIF, jadi arah putar foto ponsel diterapkan dulu.
        if ($type === IMAGETYPE_JPEG) {
            if (!function_exists('exif_read_data')) {
                return false;
            }
            $exif = @exif_read_data($path);
            $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
            $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
            if ($angle !== 0) {
                $rotated = imagerotate($src, $angle, 0);
                if ($rotated) {
                    $src = $rotated;
                }
            }
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $scale = $maxSide / max($w, $h);
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        if ($type !== IMAGETYPE_JPEG) {   // pertahankan transparansi PNG/WEBP
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        $tmp = $path . '.tmp';   // tulis ke file sementara agar file asli tidak rusak bila gagal
        $ok = match ($type) {
            IMAGETYPE_JPEG => imagejpeg($dst, $tmp, 85),
            IMAGETYPE_PNG  => imagepng($dst, $tmp, 6),
            default        => imagewebp($dst, $tmp, 85),
        };
        if (!$ok) {
            @unlink($tmp);
            return false;
        }
        return rename($tmp, $path);
    }
}