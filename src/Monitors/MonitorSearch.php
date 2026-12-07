<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Contents\ContentsOptions;
use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Select the search and contents to run on a monitor's schedule.
 */
readonly class MonitorSearch implements JsonSerializable
{
    /**
     * Configure the query that a Search Monitor repeats.
     *
     * @param string $query Natural-language query to repeat on each run.
     * @param int|null $numResults Maximum number of results to request.
     * @param list<string>|null $includeDomains Domains allowed in the results.
     * @param list<string>|null $excludeDomains Domains excluded from the results.
     * @param ContentsOptions|null $contents Content extraction settings for each result.
     */
    public function __construct(
        public string $query,
        public ?int $numResults = null,
        public ?array $includeDomains = null,
        public ?array $excludeDomains = null,
        public ?ContentsOptions $contents = null,
    ) {}

    /**
     * Return the search body.
     */
    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}
