<?php

namespace App\Services\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Service internal tidak dapat dipakai saat ini: koneksi gagal, timeout,
 * respons 5xx/408, respons tidak sesuai kontrak, atau konfigurasi belum lengkap.
 * Pemanggil sebaiknya melakukan degradasi halus (docs/ARSITEKTUR.md §2).
 */
final class ServiceUnavailable extends RuntimeException
{
    public function __construct(
        string $message = 'Service internal sedang tidak tersedia.',
        public readonly ?int $status = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
