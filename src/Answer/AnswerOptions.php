<?php

declare(strict_types=1);

namespace Exa\Answer;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Options for an answer with citations.
 */
readonly class AnswerOptions implements JsonSerializable
{
    /**
     * Configure how Exa generates an answer and returns its sources.
     *
     * @param bool $text Include source text in citations.
     * @param string $model Model ID used for this answer.
     * @param ?string $systemPrompt Instructions for answer generation.
     * @param ?stdClass $outputSchema JSON Schema for the answer.
     * @param string|stdClass|null $userLocation Country code or location object.
     * @param ?string $userIdentifier Opaque identifier for the end user.
     */
    public function __construct(
        public bool $text = false,
        public string $model = 'exa',
        public ?string $systemPrompt = null,
        public ?stdClass $outputSchema = null,
        public string|stdClass|null $userLocation = null,
        public ?string $userIdentifier = null,
    ) {}

    /**
     * Convert the specified options to Exa’s wire format.
     */
    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}
