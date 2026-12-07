<?php

declare(strict_types=1);

namespace Exa\Search;

/**
 * Common search modes.
 */
enum SearchType: string
{
    case Auto = 'auto';
    case Lite = 'lite';
    case Deep = 'deep';
    case DeepLite = 'deep-lite';
    case DeepReasoning = 'deep-reasoning';
    case Neural = 'neural';
    case Keyword = 'keyword';
    case Hybrid = 'hybrid';
    case Fast = 'fast';
    case Instant = 'instant';
}
