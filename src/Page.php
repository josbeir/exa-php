<?php

declare(strict_types=1);

namespace Exa;

/**
 * One page of results and its continuation cursor.
 *
 * @template T
 */
readonly class Page
{
    /**
     * Represent one page in a cursor-based list.
     *
     * @param list<T> $data Items in this page, in API order.
     * @param bool $hasMore Whether Exa reports more items after this page.
     * @param string|null $nextCursor Cursor for the next page, when available.
     * @param int|null $version Monitor data version on list endpoints that return one.
     */
    public function __construct(
        public array $data,
        public bool $hasMore,
        public ?string $nextCursor,
        public ?int $version = null,
    ) {}
}
