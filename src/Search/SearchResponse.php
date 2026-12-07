<?php

declare(strict_types=1);

namespace Exa\Search;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * The results, content statuses, and metadata returned by Search or Contents.
 */
readonly class SearchResponse implements JsonSerializable
{
    /**
     * Represent a Search or Contents response and its metadata.
     *
     * @param list<SearchResult> $results Retrieved pages and any requested contents.
     * @param string|null $requestId Exa request identifier, when available.
     * @param list<stdClass> $statuses Per-URL content retrieval statuses.
     * @param list<stdClass> $warnings Warnings about how the API interpreted the request.
     * @param list<stdClass> $notices Notes about how the API produced the results.
     * @param stdClass|null $output Synthesized output and grounding, when requested.
     * @param stdClass|null $costDollars Cost breakdown in US dollars, when returned.
     * @param stdClass|null $decisions Answers to requested decision questions.
     * @param stdClass $raw Original response object retained for serialization.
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

    /**
     * Decode the response fields into the SDK value.
     *
     * @internal
     * @param stdClass $value Decoded server response to map into the SDK value.
     */
    public static function fromWire(stdClass $value): self
    {
        return self::withResults($value, Wire::requiredObjects($value->results ?? null, 'results'));
    }

    /**
     * Contents may report statuses without a results field.
     *
     * @internal
     * @param stdClass $value Decoded server response to map into the SDK value.
     */
    public static function fromContentsWire(stdClass $value): self
    {
        $results = property_exists($value, 'results') ? Wire::requiredObjects($value->results ?? null, 'results') : [];

        return self::withResults($value, $results);
    }

    /**
     * Map validated results alongside the optional response metadata.
     *
     * @param stdClass $value Decoded JSON value to inspect.
     * @param list<stdClass> $results Validated result objects from the response.
     */
    private static function withResults(stdClass $value, array $results): self
    {
        return new self(
            array_map(SearchResult::fromWire(...), $results),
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

    /**
     * Preserve known answers and retain unrecognized ones under raw.
     *
     * @internal
     * @param mixed $value Decoded decisions field from Exa.
     */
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

    /**
     * Return the full server representation.
     */
    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}
