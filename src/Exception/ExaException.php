<?php

declare(strict_types=1);

namespace Exa\Exception;

use RuntimeException;
use Throwable;

/** An Exa API error, including its response status and optional request ID. */
class ExaException extends RuntimeException
{
    /** @param array<array-key, mixed> $details The decoded error envelope, when available. */
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly ?string $requestId = null,
        public readonly ?string $errorCode = null,
        public readonly array $details = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
