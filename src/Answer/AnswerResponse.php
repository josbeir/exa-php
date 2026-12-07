<?php

declare(strict_types=1);

namespace Exa\Answer;

use Exa\Exception\ProtocolException;
use Exa\Internal\Wire;
use Exa\Search\SearchResult;
use JsonSerializable;
use stdClass;

/**
 * An answer grounded in the returned citations.
 */
readonly class AnswerResponse implements JsonSerializable
{
    /**
     * Represent an answer and its supporting sources.
     *
     * @param string|stdClass $answer Synthesized answer text or structured output.
     * @param list<SearchResult> $citations Sources cited by the answer.
     * @param string|null $requestId Exa request identifier, when available.
     * @param stdClass|null $costDollars Cost breakdown in US dollars, when returned.
     * @param stdClass $raw Original response object retained for serialization.
     */
    public function __construct(
        public string|stdClass $answer,
        public array $citations,
        public ?string $requestId,
        public ?stdClass $costDollars,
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
        /**
         * @var mixed $answer
         */
        $answer = $value->answer ?? null;
        if (!is_string($answer) && !$answer instanceof stdClass) {
            throw new ProtocolException('Exa did not return an answer string or object.');
        }

        return new self(
            $answer,
            array_map(SearchResult::fromWire(...), Wire::objects($value->citations ?? null)),
            Wire::string($value->requestId ?? null),
            Wire::object($value->costDollars ?? null),
            $value,
        );
    }

    /**
     * Return the full server representation.
     */
    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}
