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
    private ?StreamingResponse $response = null;

    private bool $started = false;

    private bool $closed = false;

    /**
     * @internal
     * @param Closure(): StreamingResponse $open
     * @param Closure(StreamingResponse): iterable<T> $read
     */
    public function __construct(
        private readonly Closure $open,
        private readonly Closure $read,
    ) {}

    /** @return Generator<int, T, mixed, void> */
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

    /** @return Generator<int, T> */
    private function items(StreamingResponse $response): Generator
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

    private function isClosed(): bool
    {
        return $this->closed;
    }

    /** Stop reading and release the underlying connection. */
    public function close(): void
    {
        $this->closed = true;
        $response = $this->response;
        $this->response = null;
        $response?->close();
    }
}
