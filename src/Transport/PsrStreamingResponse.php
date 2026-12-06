<?php

declare(strict_types=1);

namespace Exa\Transport;

use Exa\Exception\TransportException;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/** @internal Reads the PSR-7 body one chunk at a time. */
final readonly class PsrStreamingResponse implements StreamingResponse
{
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
        while (!$body->eof()) {
            $this->context->check();
            try {
                $bytes = $body->read(8192);
            } catch (RuntimeException $exception) {
                $this->context->check();
                throw new TransportException('Could not read the Exa response.', previous: $exception);
            }

            $this->context->check();
            if ($bytes !== '') {
                yield $bytes;
            }
        }
    }

    public function close(): void
    {
        $this->response->getBody()->close();
    }
}
