<?php

declare(strict_types=1);

namespace Exa\Transport;

use Exa\Exception\TransportException;
use Generator;
use Symfony\Contracts\HttpClient\ChunkInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/** @internal Bridges the component's stream to the SDK's transport contract. */
final readonly class SymfonyResponse implements StreamingResponse
{
    /**
     * @param Generator<int, ChunkInterface> $stream
     * @param array<string, list<string>> $headers
     */
    public function __construct(
        private ResponseInterface $response,
        private Generator $stream,
        private RequestContext $context,
        private int $status,
        public array $headers,
    ) {}

    public function statusCode(): int
    {
        return $this->status;
    }

    public function headerLine(string $name): string
    {
        return implode(', ', $this->headers[strtolower($name)] ?? []);
    }

    /** @return iterable<string> */
    public function chunks(): iterable
    {
        try {
            for (; $this->stream->valid(); $this->stream->next()) {
                $chunk = $this->stream->current();
                $this->context->check();
                $content = $chunk->getContent();
                if ($content !== '') {
                    yield $content;
                }
            }

            $this->context->check();
        } catch (TransportExceptionInterface $transportException) {
            $this->context->check();
            throw new TransportException('Could not read the Exa response.', previous: $transportException);
        }
    }

    public function close(): void
    {
        $this->response->cancel();
    }
}
