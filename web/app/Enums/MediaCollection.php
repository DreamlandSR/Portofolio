<?php

namespace App\Enums;

/**
 * Koleksi media beserta lebar maksimum varian (dalam rentang kontrak
 * `max_width` 320–2560 dan `thumb_width` 120–800).
 */
enum MediaCollection: string
{
    case Screenshots = 'screenshots';
    case Cover = 'cover';
    case Photo = 'photo';

    public function maxWidth(): int
    {
        return match ($this) {
            self::Photo => 800,
            self::Screenshots, self::Cover => 1600,
        };
    }

    /**
     * Koleksi yang memiliki satu gambar sampul (screenshot proyek).
     */
    public function hasCover(): bool
    {
        return $this === self::Screenshots;
    }

    /**
     * Lebar varian kecil. Dipilih agar ponsel (≈412 px CSS × DPR 2) tidak perlu mengunduh
     * gambar penuh: sampul/screenshot tampil selebar layar, foto profil ±10rem.
     */
    public function thumbWidth(): int
    {
        return match ($this) {
            self::Photo => 480,
            self::Screenshots, self::Cover => 800,
        };
    }
}
