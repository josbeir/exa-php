<?php

declare(strict_types=1);

namespace Exa;

/**
 * Distinguishes an omitted update field from a field explicitly set to null.
 */
enum Omitted
{
    case Value;
}
