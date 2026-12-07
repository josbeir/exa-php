<?php

declare(strict_types=1);

namespace Exa\Search;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * A source returned by Search, Contents, or Answer.
 */
readonly class SearchResult implements JsonSerializable
{
    /**
     * Represent a page returned or cited by Exa.
     *
     * @param string $url URL of the source.
     * @param string|null $title Page title, when available.
     * @param string|null $id Document ID that can be used with Contents.
     * @param string|null $publishedDate Estimated publication timestamp, when available.
     * @param string|null $author Source author, when available.
     * @param string|null $text Extracted page text, when requested.
     * @param list<string> $highlights Query-relevant passages, in response order.
     * @param string|null $summary Generated page summary, when requested.
     * @param list<SearchResult> $subpages Additional pages extracted from this source.
     * @param stdClass|null $extras Additional extraction fields, when returned.
     * @param stdClass|null $raw Original response object retained for serialization.
     */
    public function __construct(
        public string $url,
        public ?string $title = null,
        public ?string $id = null,
        public ?string $publishedDate = null,
        public ?string $author = null,
        public ?string $text = null,
        public array $highlights = [],
        public ?string $summary = null,
        public array $subpages = [],
        public ?stdClass $extras = null,
        private ?stdClass $raw = null,
    ) {}

    /**
     * Decode a source while retaining its full server representation.
     *
     * @internal
     * @param stdClass $value Decoded server response to map into the SDK value.
     */
    public static function fromWire(stdClass $value): self
    {
        return new self(
            Wire::requiredString($value->url ?? null, 'url'),
            Wire::string($value->title ?? null),
            Wire::string($value->id ?? null),
            Wire::string($value->publishedDate ?? null),
            Wire::string($value->author ?? null),
            Wire::string($value->text ?? null),
            Wire::strings($value->highlights ?? null),
            Wire::string($value->summary ?? null),
            array_map(self::fromWire(...), Wire::objects($value->subpages ?? null)),
            Wire::object($value->extras ?? null),
            $value,
        );
    }

    /**
     * Return the full result, including fields added by the server.
     */
    public function jsonSerialize(): stdClass
    {
        if ($this->raw instanceof stdClass) {
            return clone $this->raw;
        }

        $values = get_object_vars($this);
        unset($values['raw']);

        return Wire::present($values);
    }
}
