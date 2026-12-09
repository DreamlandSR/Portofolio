<?php

namespace App\Services\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Unggahan gambar gagal di service. Pesannya aman ditampilkan ke admin.
 */
final class MediaUploadFailed extends RuntimeException
{
    public static function dari(Throwable $e): self
    {
        $pesan = match (true) {
            $e instanceof ServiceRejected && $e->errorCode === 'unsupported_media_type' => 'Format gambar tidak didukung atau file rusak. Gunakan JPG, PNG, atau WebP.',
            $e instanceof ServiceRejected && $e->errorCode === 'payload_too_large' => 'Gambar terlalu besar (maksimal 5 MB dan 40 megapiksel).',
            $e instanceof ServiceRejected => 'Gambar ditolak layanan optimasi. Coba file lain.',
            default => 'Layanan optimasi gambar sedang tidak tersedia. Coba lagi beberapa saat.',
        };

        return new self($pesan, 0, $e);
    }
}
