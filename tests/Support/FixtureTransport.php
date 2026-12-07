<?php

declare(strict_types=1);

namespace Exa\Tests\Support;

use Exa\Transport\RequestContext;
use Exa\Transport\StreamingResponseInterface;
use Exa\Transport\StreamingTransportInterface;
use Psr\Http\Message\RequestInterface;

final class FixtureTransport implements StreamingTransportInterface, StreamingResponseInterface
{
    public ?RequestInterface $request = null;

    public int $closeCount = 0;

    public int $chunkCount = 0;

    /**
     * @param list<string> $bytes
     */
    public function __construct(
        private readonly array $bytes,
        private readonly int $status = 200,
        private readonly string $contentType = 'text/event-stream',
    ) {}

    public function open(RequestInterface $request, RequestContext $context): StreamingResponseInterface
    {
        $this->request = $request;
        $context->check();

        return $this;
    }

    public function statusCode(): int
    {
        return $this->status;
    }

    public function headerLine(string $name): string
    {
        return strtolower($name) === 'content-type' ? $this->contentType : 'stream-id';
    }

    /**
     * @return iterable<string>
     */
    public function chunks(): iterable
    {
        foreach ($this->bytes as $chunk) {
            $this->chunkCount++;

            yield $chunk;
        }
    }

    public function close(): void
    {
        $this->closeCount++;
    }
}
