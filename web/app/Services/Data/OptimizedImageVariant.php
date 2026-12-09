<?php

namespace App\Services\Data;

/**
 * Satu varian WebP dari `POST /v1/images/optimize` (data sudah di-decode dari base64).
 */
final readonly class OptimizedImageVariant
{
    public function __construct(
        public int $width,
        public int $height,
        public string $bytes,
    ) {}
}
