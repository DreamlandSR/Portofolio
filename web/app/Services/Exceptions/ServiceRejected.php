<?php

namespace App\Services\Exceptions;

use RuntimeException;

/**
 * Service menolak permintaan (4xx). `errorCode` diambil dari body error
 * kontrak (`error.code` di docs/api/openapi.yaml), atau `unknown`.
 */
final class ServiceRejected extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $fields
     */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly array $fields = [],
    ) {
        parent::__construct($message, $status);
    }
}
