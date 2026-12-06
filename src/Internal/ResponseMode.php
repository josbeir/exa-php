<?php

declare(strict_types=1);

namespace Exa\Internal;

/** @internal Selects the wire format for an HTTP response. */
enum ResponseMode
{
    case Buffered;
    case EventStream;
}
