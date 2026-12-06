<?php

declare(strict_types=1);

namespace Exa\Search;

use stdClass;

/** An incremental Search or Answer update with text, sources, or request metadata. */
readonly class SearchChunk
{
    /**
     * @param list<SearchResult> $citations
     * @param list<stdClass> $warnings
     */
    public function __construct(
        public ?string $content = null,
        public array $citations = [],
        public array $warnings = [],
        public ?stdClass $decisions = null,
        public ?stdClass $costDollars = null,
    ) {}
}
