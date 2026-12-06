<?php

declare(strict_types=1);

namespace Exa\Transport;

use InvalidArgumentException;

/** Per-request transport settings and overrides for fields supported by Exa. */
readonly class RequestOptions
{
    /**
     * @param int|null $timeoutMs Positive SDK deadline in milliseconds. Configure in-flight timeouts in your HTTP client.
     * @param array<string, mixed> $body Fields merged over the request JSON object.
     * @param array<string, scalar|list<scalar>|null> $query Query overrides. Null removes a parameter.
     * @param array<string, string|null> $headers Case-insensitive overrides. Null removes a header.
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

    /** @internal Apply the next pagination cursor to the original request options. */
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
