<?php

declare(strict_types=1);

namespace Exa\Transport;

use Closure;
use Generator;
use IteratorAggregate;
use LogicException;

/**
 * A lazy, single-use stream. Close it explicitly when retaining it after an early break.
 *
 * @template T
 * @implements IteratorAggregate<int, T>
 */
final class Stream implements IteratorAggregate
{
    private ?StreamingResponseInterface $response = null;

    private bool $started = false;

    private bool $closed = false;

    /**
     * Create a lazy stream that acquires its response on first iteration.
     *
     * @internal
     * @param Closure(): StreamingResponseInterface $open Callback that opens the live HTTP response.
     * @param Closure(StreamingResponseInterface): iterable<T> $read Callback that decodes the response into items.
     */
    public function __construct(
        private readonly Closure $open,
        private readonly Closure $read,
    ) {}

    /**
     * Open the response and iterate over its decoded items once.
     *
     * @return Generator<int, T, mixed, void>
     * @throws LogicException If the stream is closed or iteration has already started.
     */
    public function getIterator(): Generator
    {
        if ($this->started || $this->closed) {
            throw new LogicException('An Exa stream can only be iterated once.');
        }

        $this->started = true;
        try {
            $response = ($this->open)();
            $this->response = $response;
            if (!$this->isClosed()) {
                yield from $this->items($response);
            }
        } finally {
            $this->close();
        }
    }

    /**
     * Yield decoded items until the consumer closes the stream.
     *
     * @param StreamingResponseInterface $response Open HTTP response providing incremental bytes.
     * @return Generator<int, T>
     */
    private function items(StreamingResponseInterface $response): Generator
    {
        foreach (($this->read)($response) as $item) {
            if ($this->isClosed()) {
                return;
            }

            yield $item;
            if ($this->isClosed()) {
                return;
            }
        }
    }

    /**
     * Check whether a consumer closed the stream while iteration was suspended.
     */
    private function isClosed(): bool
    {
        return $this->closed;
    }

    /**
     * Stop reading and release the underlying connection.
     */
    public function close(): void
    {
        $this->closed = true;
        $response = $this->response;
        $this->response = null;
        $response?->close();
    }
}
