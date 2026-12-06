<?php

declare(strict_types=1);

namespace Exa\Transport;

use Psr\Http\Message\RequestInterface;

/** HTTP transport that can return response bytes incrementally. */
interface StreamingTransport
{
    /**
     * Open the response and make its status and headers available.
     *
     * The adapter should check the context during I/O and close on failure.
     * The caller owns the returned stream.
     */
    public function open(RequestInterface $request, RequestContext $context): StreamingResponse;
}
