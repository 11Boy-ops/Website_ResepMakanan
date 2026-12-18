<?php
declare(strict_types=1);

namespace ResepKita\Core;

/** Fungsi format kecil yang dipakai bersama. */
final class Format
{
    public static function isoDate(?string $dt): ?string
    {
        return $dt ? str_replace(' ', 'T', $dt) : null;
    }
}