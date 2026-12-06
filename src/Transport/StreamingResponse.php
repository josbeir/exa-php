<?php

declare(strict_types=1);

namespace Exa\Transport;

/** An open HTTP response. Reading and closing may be driven by the caller's runtime. */
interface StreamingResponse
{
    /** Return the HTTP status code. */
    public function statusCode(): int;

    /** Return a case-insensitive header lookup, or an empty string when absent. */
    public function headerLine(string $name): string;

    /** @return iterable<string> Incremental response bytes. */
    public function chunks(): iterable;

    /** Release the connection. Implementations must allow repeated calls. */
    public function close(): void;
}
