<?php

declare(strict_types=1);

namespace Ozdal97\LaravelIdempotency\Exceptions;

use Exception;

/**
 * Idempotency-Key header'ı eksik olduğunda fırlatılır
 */
final class MissingIdempotencyKeyException extends Exception
{
    public function __construct(string $headerName)
    {
        parent::__construct(
            "İstek için '{$headerName}' header'ı zorunludur.",
            400
        );
    }
}

