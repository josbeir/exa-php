<?php

declare(strict_types=1);

namespace Exa\Tests\Unit\Internal;

use Exa\Internal\Sse;
use Generator;
use PHPUnit\Framework\TestCase;

final class SseTest extends TestCase
{
    public function testBareCarriageReturnDispatchesBeforeAnotherRead(): void
    {
        $frames = Sse::frames($this->bareCarriageReturnChunks());
        $frames->rewind();
        self::assertSame('first', $frames->current()['data']);
    }

    public function testSplitCrLfAndBomAreHandledAndAnUnterminatedFrameIsDiscarded(): void
    {
        $frames = Sse::frames(["\xEF", "\xBB\xBFdata: first\r", "\ndata: second\r", "\n\r", "\ndata: incomplete\n"]);
        self::assertSame([['event' => null, 'id' => null, 'data' => "first\nsecond"]], iterator_to_array($frames));
    }

    /**
     * @return Generator<int, string>
     */
    private function bareCarriageReturnChunks(): Generator
    {
        yield "data: first\r";
        yield "\r";
        self::fail('Reading a complete event must not pull the next chunk.');
    }
}
