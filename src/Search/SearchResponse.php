<?php

declare(strict_types=1);

namespace Exa\Search;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/** The results, content statuses, and metadata returned by Search or Contents. */
readonly class SearchResponse implements JsonSerializable
{
    /**
     * @param list<SearchResult> $results
     * @param list<stdClass> $statuses
     * @param list<stdClass> $warnings
     * @param list<stdClass> $notices
     */
    public function __construct(
        public array $results,
        public ?string $requestId,
        public array $statuses,
        public array $warnings,
        public array $notices,
        public ?stdClass $output,
        public ?stdClass $costDollars,
        public ?stdClass $decisions,
        private stdClass $raw,
    ) {}

    /** @internal */
    public static function fromWire(stdClass $value): self
    {
        return new self(
            array_map(SearchResult::fromWire(...), Wire::objects($value->results ?? null)),
            Wire::string($value->requestId ?? null),
            Wire::objects($value->statuses ?? null),
            Wire::objects($value->warnings ?? null),
            Wire::objects($value->notices ?? null),
            Wire::object($value->output ?? null),
            Wire::object($value->costDollars ?? null),
            self::normalizeDecisions($value->decisions ?? null),
            $value,
        );
    }

    /** @internal Preserve known answers and retain unrecognized ones under raw. */
    public static function normalizeDecisions(mixed $value): ?stdClass
    {
        $decision = Wire::object($value);
        $answers = Wire::object($decision->answers ?? null);
        if (!$decision instanceof stdClass || !$answers instanceof stdClass) {
            return null;
        }

        $normalized = [];
        $objects = array_filter(
            get_object_vars($answers),
            static fn(mixed $answer): bool => $answer instanceof stdClass,
        );
        foreach ($objects as $name => $answer) {
            $normalized[$name] = in_array($answer->type ?? null, ['noul', 'choice', 'score', 'refusal'], strict: true)
                ? $answer
                : (object) ['type' => 'unknown', 'raw' => $answer];
        }

        return (object) [...get_object_vars($decision), 'answers' => (object) $normalized];
    }

    /** Return the full server representation. */
    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}
