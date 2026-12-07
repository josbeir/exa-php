<?php

declare(strict_types=1);

namespace Exa\Search;

use stdClass;

/**
 * An incremental Search or Answer update with text, sources, or request metadata.
 */
readonly class SearchChunk
{
    /**
     * Represent an update from a Search or Answer stream.
     *
     * @param string|null $content A fragment of synthesized text.
     * @param list<SearchResult> $citations Sources cited by the synthesis.
     * @param list<stdClass> $warnings Warnings about the request.
     * @param stdClass|null $decisions Answers to any decision questions.
     * @param stdClass|null $costDollars Cost details in US dollars.
     * @param string|null $type Native Search event type, when supplied by Exa.
     * @param list<SearchResult> $results Sources retrieved by Search.
     * @param list<stdClass> $grounding Field-level citations and confidence for the synthesis.
     * @param stdClass|null $output Final synthesis, including its content and grounding.
     * @param int|float|null $searchTime Server-side processing time in milliseconds.
     * @param list<stdClass> $notices Notices about how Search produced its results.
     */
    public function __construct(
        public ?string $content = null,
        public array $citations = [],
        public array $warnings = [],
        public ?stdClass $decisions = null,
        public ?stdClass $costDollars = null,
        public ?string $type = null,
        public array $results = [],
        public array $grounding = [],
        public ?stdClass $output = null,
        public int|float|null $searchTime = null,
        public array $notices = [],
    ) {}
}
