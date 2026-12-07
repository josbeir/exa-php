<?php

declare(strict_types=1);

namespace Exa\Tests\Unit\Transport;

use Exa\Tests\Support\FixtureTransport;
use Exa\Transport\Stream;
use Exa\Transport\StreamingResponseInterface;
use Fiber;
use Generator;
use PHPUnit\Framework\TestCase;

final class StreamTest extends TestCase
{
    public function testCloseWhileOpeningReleasesResponseWithoutReading(): void
    {
        $response = new FixtureTransport(['unused body']);
        $stream = new Stream(
            static function () use ($response): StreamingResponseInterface {
                Fiber::suspend();

                return $response;
            },
            static fn(StreamingResponseInterface $response): iterable => $response->chunks(),
        );
        $consumer = new Fiber(static fn(): array => iterator_to_array($stream));
        $consumer->start();

        $stream->close();
        $consumer->resume();

        self::assertSame([], $consumer->getReturn());
        self::assertSame(0, $response->chunkCount);
        self::assertSame(1, $response->closeCount);
    }

    public function testCloseWhileDecodingSuppressesTheInFlightItem(): void
    {
        $response = new FixtureTransport([]);
        $stream = new Stream(static fn(): StreamingResponseInterface => $response, static function (): Generator {
            Fiber::suspend();
            yield 'decoded item';
        });
        $consumer = new Fiber(static fn(): array => iterator_to_array($stream));
        $consumer->start();

        $stream->close();
        $consumer->resume();

        self::assertSame([], $consumer->getReturn());
        self::assertSame(1, $response->closeCount);
    }
}
