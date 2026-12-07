<?php

declare(strict_types=1);

namespace Exa\Tools;

use Closure;
use Exa\Search\SearchResponse;
use InvalidArgumentException;
use JsonSerializable;
use stdClass;
use Throwable;

/**
 * An executable Exa tool with a model-facing definition.
 */
readonly class Tool implements JsonSerializable
{
    /**
     * Define an executable tool for a model provider.
     *
     * @param string $name Function name presented to the model.
     * @param string $description Instructions explaining when to use the tool.
     * @param stdClass $jsonSchema JSON Schema for the model’s arguments.
     * @param Closure(stdClass): SearchResponse $execution Callback that validates arguments and calls Exa.
     * @param bool $search Whether to include Search notices and use the Search empty-result message.
     * @param ToolFormat $format Provider format used when serializing the definition.
     */
    public function __construct(
        public string $name,
        public string $description,
        public stdClass $jsonSchema,
        private Closure $execution,
        private bool $search,
        private ToolFormat $format = ToolFormat::Neutral,
    ) {}

    /**
     * Reuse the same executable tool with a provider's definition.
     *
     * @internal
     * @param ToolFormat $format Provider format for the resulting tool definition.
     */
    public function for(ToolFormat $format): self
    {
        return new self($this->name, $this->description, $this->jsonSchema, $this->execution, $this->search, $format);
    }

    /**
     * Return the definition to send to the provider.
     */
    public function jsonSerialize(): stdClass
    {
        $base = ['name' => $this->name, 'description' => $this->description];
        $function = (object) [...$base, 'parameters' => $this->jsonSchema];

        return match ($this->format) {
            ToolFormat::Neutral => $function,
            ToolFormat::OpenAIChat => (object) ['type' => 'function', 'function' => $function],
            ToolFormat::OpenAIResponses => (object) [
                'type' => 'function',
                ...$base,
                'parameters' => $this->jsonSchema,
                'strict' => false,
            ],
            ToolFormat::Anthropic => (object) [...$base, 'input_schema' => $this->jsonSchema],
        };
    }

    /**
     * Validate and execute a tool call, returning the full Exa response.
     *
     * @param mixed $args Provider-supplied arguments as a decoded object or associative array.
     */
    public function execute(mixed $args): SearchResponse
    {
        $object = self::object($args) ?? throw new InvalidArgumentException('Tool arguments must be a JSON object.');

        return ($this->execution)($object);
    }

    /**
     * Format source text and metadata for a model.
     *
     * @param SearchResponse $response Exa response whose results and notices become model-facing text.
     */
    public function format(SearchResponse $response): string
    {
        $results = [];
        foreach ($response->results as $result) {
            $lines = [
                'Title: ' . ($result->title ?? 'N/A'),
                'URL: ' . $result->url,
                'Published: ' . ($result->publishedDate ?? 'N/A'),
                'Author: ' . ($result->author ?? 'N/A'),
            ];
            if ($result->summary !== null && $result->summary !== '') {
                $lines[] = 'Summary: ' . $result->summary;
            }
            if ($result->highlights !== []) {
                $lines[] = "Highlights:\n" . implode("\n", $result->highlights);
            }
            if ($result->highlights === [] && $result->text !== null && $result->text !== '') {
                $lines[] = 'Text: ' . $result->text;
            }

            $results[] = implode("\n", $lines);
        }

        $empty = $this->search ? 'No search results found.' : 'No contents found.';
        $text = $results === [] ? $empty : implode("\n\n---\n\n", $results);
        $notes = [];
        if ($this->search) {
            foreach ($response->notices as $notice) {
                if (!is_string($notice->message ?? null)) {
                    continue;
                }

                $notes[] = 'Note: ' . $notice->message;
            }
        }

        return $notes === [] ? $text : implode("\n", $notes) . "\n\n" . $text;
    }

    /**
     * Execute and format a tool call, including an error message on failure.
     *
     * @param mixed $args Provider-supplied arguments as a decoded object or associative array.
     */
    public function run(mixed $args): string
    {
        try {
            return $this->format($this->execute($args));
        } catch (Throwable $throwable) {
            return 'Error: ' . $throwable->getMessage();
        }
    }

    /**
     * Normalize a provider's list of records.
     *
     * @internal
     * @param mixed $value Decoded provider list to normalize.
     * @return list<stdClass>
     */
    public static function records(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter(
            array_map(self::object(...), $value),
            static fn(?stdClass $item): bool => $item instanceof stdClass,
        ));
    }

    /**
     * Accept JSON-decoded records and PHP associative records.
     *
     * @internal
     * @param mixed $value Decoded provider value or associative array.
     */
    public static function object(mixed $value): ?stdClass
    {
        return match (true) {
            $value instanceof stdClass => $value,
            is_array($value) && (!array_is_list($value) || $value === []) => (object) $value,
            default => null,
        };
    }
}
