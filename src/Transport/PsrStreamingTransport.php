<?php

declare(strict_types=1);

namespace Exa\Transport;

use Closure;
use Exa\Exception\TransportException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/** Streams a live PSR-7 response opened by an application-provided callback. */
final readonly class PsrStreamingTransport implements StreamingTransport
{
    /**
     * @param Closure(RequestInterface, RequestContext): ResponseInterface $open Open an unbuffered response. Configure I/O timeouts and cancellation in the HTTP client.
     */
    public function __construct(
        private Closure $open,
    ) {}

    public function open(RequestInterface $request, RequestContext $context): StreamingResponse
    {
        $context->check();
        try {
            $response = ($this->open)($request, $context);
        } catch (ClientExceptionInterface $clientException) {
            $context->check();
            throw new TransportException('Could not open the Exa response.', previous: $clientException);
        }

        $stream = new PsrStreamingResponse($response, $context);
        try {
            $context->check();
        } catch (TransportException $transportException) {
            $stream->close();
            throw $transportException;
        }

        return $stream;
    }
}
