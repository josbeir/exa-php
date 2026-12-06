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
    /** @param list<T> $data Items in this page, in API order. */
    public function __construct(
        public array $data,
        public bool $hasMore,
        public ?string $nextCursor,
        public ?int $version = null,
    ) {}
}
