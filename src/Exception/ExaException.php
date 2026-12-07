<?php

declare(strict_types=1);

namespace Exa\Exception;

use RuntimeException;
use Throwable;

/**
 * An Exa API error, including its response status and optional request ID.
 */
class ExaException extends RuntimeException
{
    /**
     * Create an exception with the available response metadata.
     *
     * @param string $message Description of the failure.
     * @param int $statusCode HTTP status, or zero when no HTTP response is available.
     * @param string|null $requestId Exa request identifier, when available.
     * @param string|null $errorCode Machine-readable Exa error code or tag, when available.
     * @param array<array-key, mixed> $details The decoded error envelope, when available.
     * @param Throwable|null $previous Original exception, when the SDK is wrapping a failure.
     */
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
