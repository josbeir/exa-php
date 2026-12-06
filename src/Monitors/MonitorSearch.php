<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Contents\ContentsOptions;
use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/** Select the search and contents to run on a monitor's schedule. */
readonly class MonitorSearch implements JsonSerializable
{
    /**
     * @param list<string>|null $includeDomains
     * @param list<string>|null $excludeDomains
     */
    public function __construct(
        public string $query,
        public ?int $numResults = null,
        public ?array $includeDomains = null,
        public ?array $excludeDomains = null,
        public ?ContentsOptions $contents = null,
    ) {}

    /** Return the search body. */
    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}
