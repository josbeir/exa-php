<?php

declare(strict_types=1);

namespace Exa;

use InvalidArgumentException;

/**
 * Limits and filters for cursor-based lists.
 */
readonly class PageOptions
{
    /**
     * Choose the starting cursor, page size, and supported filters.
     *
     * @param string|null $cursor Cursor to resume from. Omit to start at the first page.
     * @param int|null $limit Positive maximum number of items per page.
     * @param string|null $status Status filter for endpoints that support it.
     * @param string|null $since Include changes since this ISO 8601 timestamp, where supported.
     * @throws InvalidArgumentException If the page limit is less than one.
     */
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
     * Convert pagination options to query parameters for the endpoint.
     *
     * @internal
     * @param string|null $filter Optional endpoint filter name, either status or since.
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
