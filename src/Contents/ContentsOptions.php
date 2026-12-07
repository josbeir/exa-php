<?php

declare(strict_types=1);

namespace Exa\Contents;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Options for extracting content from a page.
 */
readonly class ContentsOptions implements JsonSerializable
{
    /**
     * Choose which page contents Exa returns and when it recrawls.
     *
     * @param bool|stdClass|null $text Text extraction, optionally with a maxCharacters setting.
     * @param bool|stdClass|null $highlights Query-relevant highlights, optionally with extraction settings.
     * @param bool|stdClass|null $summary Summary extraction, optionally with query and schema.
     * @param ?string $livecrawl Legacy livecrawl policy. Prefer maxAgeHours for new calls.
     * @param ?int $livecrawlTimeout Live crawl timeout in milliseconds.
     * @param ?int $maxAgeHours Maximum age of cached content in hours.
     * @param ?string $snapshotAsOf Snapshot timestamp in ISO 8601 format.
     * @param ?bool $filterEmptyResults Filter pages without requested content.
     * @param ?int $subpages Maximum number of linked pages to fetch.
     * @param string|array|null $subpageTarget A topic or list of topics to guide subpage selection.
     * @param ?stdClass $extras Optional link and image link extraction.
     */
    public function __construct(
        public bool|stdClass|null $text = null,
        public bool|stdClass|null $highlights = null,
        public bool|stdClass|null $summary = null,
        public ?string $livecrawl = null,
        public ?int $livecrawlTimeout = null,
        public ?int $maxAgeHours = null,
        public ?string $snapshotAsOf = null,
        public ?bool $filterEmptyResults = null,
        public ?int $subpages = null,
        public string|array|null $subpageTarget = null,
        public ?stdClass $extras = null,
    ) {}

    /**
     * Convert the specified options to Exa’s wire format.
     */
    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}
