<?php

declare(strict_types=1);

namespace Exa\Search;

use Exa\Contents\ContentsOptions;
use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Options for Exa web search.
 */
readonly class SearchOptions implements JsonSerializable
{
    /**
     * Configure retrieval, extraction, and synthesis for a Search request.
     *
     * @param SearchType|string|null $type Search mode. Strings allow API modes added after this SDK release.
     * @param ContentsOptions|false|null $contents Content settings. Omit for default text, or pass false to opt out.
     * @param ?int $numResults Maximum number of results.
     * @param list<string>|null $includeDomains Domains to include.
     * @param list<string>|null $excludeDomains Domains to exclude.
     * @param ?string $startPublishedDate Earliest publication date in ISO 8601 format.
     * @param ?string $endPublishedDate Latest publication date in ISO 8601 format.
     * @param SearchCategory|string|null $category Optional data category.
     * @param list<string>|null $flags Experimental search flags.
     * @param string|stdClass|null $userLocation Country code or location object.
     * @param ?string $objective The goal this search serves.
     * @param ?string $userIdentifier Opaque identifier for the end user.
     * @param ?bool $moderation Enable moderation if supported by the API.
     * @param ?string $systemPrompt Instructions for synthesized output.
     * @param ?stdClass $outputSchema JSON Schema describing synthesized output.
     * @param ?stdClass $decisions Structured questions to answer from search results.
     * @param list<string>|null $additionalQueries Alternative queries for deep Search.
     * @param list<string> $betas Exa beta tokens.
     */
    public function __construct(
        public SearchType|string|null $type = null,
        public ContentsOptions|false|null $contents = null,
        public ?int $numResults = null,
        public ?array $includeDomains = null,
        public ?array $excludeDomains = null,
        public ?string $startPublishedDate = null,
        public ?string $endPublishedDate = null,
        public SearchCategory|string|null $category = null,
        public ?array $flags = null,
        public string|stdClass|null $userLocation = null,
        public ?string $objective = null,
        public ?string $userIdentifier = null,
        public ?bool $moderation = null,
        public ?string $systemPrompt = null,
        public ?stdClass $outputSchema = null,
        public ?stdClass $decisions = null,
        public ?array $additionalQueries = null,
        public array $betas = [],
    ) {}

    /**
     * Apply the tool's extraction and search defaults.
     *
     * @internal
     * @param string|null $objective How the model will use the search results.
     */
    public function forTool(?string $objective): self
    {
        return new self(
            type: $this->type ?? SearchType::Auto,
            contents: $this->contents ?? new ContentsOptions(highlights: true),
            numResults: $this->numResults ?? 10,
            includeDomains: $this->includeDomains,
            excludeDomains: $this->excludeDomains,
            startPublishedDate: $this->startPublishedDate,
            endPublishedDate: $this->endPublishedDate,
            category: $this->category,
            flags: $this->flags,
            userLocation: $this->userLocation,
            objective: $objective,
            userIdentifier: $this->userIdentifier,
            moderation: $this->moderation,
            systemPrompt: $this->systemPrompt,
            outputSchema: $this->outputSchema,
            decisions: $this->decisions,
            additionalQueries: $this->additionalQueries,
            betas: $this->betas,
        );
    }

    /**
     * Convert the specified options to Exa’s wire format.
     */
    public function jsonSerialize(): stdClass
    {
        $values = get_object_vars($this);
        unset($values['betas']);
        $values['type'] = $this->type instanceof SearchType ? $this->type->value : $this->type;
        $values['category'] = $this->category instanceof SearchCategory ? $this->category->value : $this->category;
        return Wire::present($values);
    }
}
