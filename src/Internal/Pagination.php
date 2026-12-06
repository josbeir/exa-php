<?php

declare(strict_types=1);

namespace Exa\Internal;

use Closure;
use Exa\Exception\ProtocolException;
use Exa\Page;
use Exa\PageOptions;
use Exa\Transport\RequestOptions;
use Generator;
use stdClass;

/** @internal Shared pagination across API resources. */
final class Pagination
{
    /**
     * @template T
     * @param Closure(stdClass): T $map
     * @return Page<T>
     */
    public static function page(stdClass $response, Closure $map): Page
    {
        $data = Wire::requiredObjects($response->data ?? null, 'data');
        /** @var mixed $hasMore */
        $hasMore = $response->hasMore ?? null;
        if (!is_bool($hasMore)) {
            throw new ProtocolException('Exa response field hasMore must be a boolean.');
        }

        /** @var mixed $cursor */
        $cursor = $response->nextCursor ?? null;
        if ($cursor !== null && !is_string($cursor)) {
            throw new ProtocolException('Exa response field nextCursor must be a string or null.');
        }

        return new Page(
            array_map($map, $data),
            $hasMore,
            $cursor,
            is_int($response->version ?? null) ? $response->version : null,
        );
    }

    /**
     * @template T
     * @param Closure(?RequestOptions): Page<T> $fetch
     * @return Generator<int, T>
     */
    public static function all(Closure $fetch, ?PageOptions $page, ?RequestOptions $options): Generator
    {
        $request = $options ?? new RequestOptions();
        $seen = [];
        $cursor = array_key_exists('cursor', $request->query)
            ? Wire::string($request->query['cursor'])
            : $page?->cursor;
        if ($cursor !== null) {
            $seen[$cursor] = true;
        }

        do {
            $result = $fetch($request);
            foreach ($result->data as $item) {
                yield $item;
            }

            $next = $result->nextCursor;
            if (!$result->hasMore) {
                return;
            }

            if ($next === null || $next === '' || array_key_exists($next, $seen)) {
                throw new ProtocolException('Exa did not advance the pagination cursor.');
            }

            $seen[$next] = true;
            $request = $request->withCursor($next);
        } while (true);
    }
}
