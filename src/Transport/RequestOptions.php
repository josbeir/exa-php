<?php

declare(strict_types=1);

namespace Exa\Transport;

use InvalidArgumentException;

/**
 * Per-request transport settings and overrides for fields supported by Exa.
 */
readonly class RequestOptions
{
    /**
     * Set overrides for one request.
     *
     * @param int|null $timeoutMs Positive SDK deadline in milliseconds. Configure in-flight timeouts in your HTTP client.
     * @param Cancellation|null $cancellation Cancellation signal shared with the caller.
     * @param array<string, mixed> $body Fields merged over the request JSON object.
     * @param array<string, scalar|list<scalar>|null> $query Query overrides. Null removes a parameter.
     * @param array<string, string|null> $headers Case-insensitive overrides. Null removes a header.
     * @throws InvalidArgumentException If the deadline is outside the supported millisecond range.
     */
    public function __construct(
        public ?int $timeoutMs = null,
        public ?Cancellation $cancellation = null,
        public array $body = [],
        public array $query = [],
        public array $headers = [],
    ) {
        if ($timeoutMs !== null && ($timeoutMs < 1 || $timeoutMs > 2_147_483_647)) {
            throw new InvalidArgumentException('timeoutMs must be between 1 and 2147483647.');
        }
    }

    /**
     * Apply the next pagination cursor to the original request options.
     *
     * @internal
     * @param string $cursor Opaque cursor returned by Exa for a subsequent page.
     */
    public function withCursor(string $cursor): self
    {
        return new self(
            $this->timeoutMs,
            $this->cancellation,
            $this->body,
            [...$this->query, 'cursor' => $cursor],
            $this->headers,
        );
    }
}
