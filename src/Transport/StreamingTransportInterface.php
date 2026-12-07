<?php

declare(strict_types=1);

namespace Exa\Transport;

use Psr\Http\Message\RequestInterface;

/**
 * HTTP transport that can return response bytes incrementally.
 */
interface StreamingTransportInterface
{
    /**
     * Open the response and make its status and headers available.
     *
     * The adapter should check the context during I/O and close on failure.
     * The caller owns the returned stream.
     *
     * @param RequestInterface $request Prepared HTTP request for Exa.
     * @param RequestContext $context Deadline and cancellation signal for the request.
     */
    public function open(RequestInterface $request, RequestContext $context): StreamingResponseInterface;
}
