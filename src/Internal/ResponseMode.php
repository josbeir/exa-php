<?php

declare(strict_types=1);

namespace Exa\Internal;

/**
 * Selects the wire format for an HTTP response.
 *
 * @internal
 */
enum ResponseMode
{
    case Buffered;
    case EventStream;
}
