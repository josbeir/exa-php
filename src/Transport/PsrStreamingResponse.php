<?php

declare(strict_types=1);

namespace Exa\Transport;

use Exa\Exception\TransportException;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/** @internal Reads the PSR-7 body one chunk at a time. */
final readonly class PsrStreamingResponse implements StreamingResponse
{
    private const int MAX_CHUNK_BYTES = 8192;

    public function __construct(
        private ResponseInterface $response,
        private RequestContext $context,
    ) {}

    public function statusCode(): int
    {
        return $this->response->getStatusCode();
    }

    public function headerLine(string $name): string
    {
        return $this->response->getHeaderLine($name);
    }

    /** @return iterable<string> */
    public function chunks(): iterable
    {
        $body = $this->response->getBody();
        $chunk = '';
        while (!$body->eof()) {
            $this->context->check();
            try {
                // A larger blocking read can wait for more data after a complete event arrives.
                $byte = $body->read(1);
            } catch (RuntimeException $exception) {
                $this->context->check();
                throw new TransportException('Could not read the Exa response.', previous: $exception);
            }

            $this->context->check();
            if ($byte === '') {
                continue;
            }

            $chunk .= $byte;
            if ($byte === "\n" || $byte === "\r" || strlen($chunk) >= self::MAX_CHUNK_BYTES) {
                yield $chunk;
                $chunk = '';
            }
        }

        if ($chunk !== '') {
            yield $chunk;
        }
    }

    public function close(): void
    {
        $this->response->getBody()->close();
    }
}
