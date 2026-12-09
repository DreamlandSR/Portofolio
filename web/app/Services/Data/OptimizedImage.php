<?php

namespace App\Services\Data;

final readonly class OptimizedImage
{
    public function __construct(
        public OptimizedImageVariant $full,
        public OptimizedImageVariant $thumb,
    ) {}
}
