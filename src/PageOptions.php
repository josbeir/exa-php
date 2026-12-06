<?php

declare(strict_types=1);

namespace Exa;

use InvalidArgumentException;

/** Limits and filters for cursor-based lists. */
readonly class PageOptions
{
    /** @param string|null $since Include changes since this ISO 8601 timestamp, where supported. */
    public function __construct(
        public ?string $cursor = null,
        public ?int $limit = null,
        public ?string $status = null,
        public ?string $since = null,
    ) {
        if ($limit !== null && $limit < 1) {
            throw new InvalidArgumentException('Page limit must be positive.');
        }
    }

    /**
     * @internal
     * @return array<string, string|int|null>
     */
    public function query(?string $filter = null): array
    {
        $query = ['cursor' => $this->cursor, 'limit' => $this->limit];

        return match ($filter) {
            'status' => [...$query, 'status' => $this->status],
            'since' => [...$query, 'since' => $this->since],
            default => $query,
        };
    }
}
