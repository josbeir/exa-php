<?php

declare(strict_types=1);

namespace Exa\Tools;

use Exa\Contents\ContentsOptions;
use Exa\Exa;
use Exa\Search\SearchOptions;
use Exa\Search\SearchResponse;
use Exa\Transport\RequestOptions;
use InvalidArgumentException;
use stdClass;

/**
 * Build provider-neutral tools that execute using this Exa client.
 */
class Tools
{
    /**
     * @var array<string, Tool>
     */
    private array $registry = [];

    /**
     * Bind tools to the authenticated SDK client that executes them.
     *
     * @internal
     * @param Exa $exa Authenticated SDK client used to execute tool calls.
     */
    public function __construct(
        private readonly Exa $exa,
    ) {}

    /**
     * Create a search tool. The default extracts query-relevant highlights.
     *
     * @param SearchOptions|null $config Search options to use when the model calls the tool.
     * @param string $name Function name presented to the model and used for dispatch.
     * @param string $description Model-facing explanation of when to call the search tool.
     * @param RequestOptions|null $request Overrides for this API request.
     */
    public function webSearch(
        ?SearchOptions $config = null,
        string $name = 'web_search',
        string $description = 'Find relevant and up-to-date web pages for a natural-language query.',
        ?RequestOptions $request = null,
    ): Tool {
        return $this->registry[$name] = new Tool(
            $name,
            $description,
            $this->schema([
                'query' => ['type' => 'string', 'description' => 'Describe the information or pages to find.'],
                'objective' => [
                    'type' => 'string',
                    'description' => 'Explain how you will use the results and which information matters.',
                ],
            ], ['query', 'objective']),
            function (stdClass $args) use ($config, $request): SearchResponse {
                if (!is_string($args->query ?? null)) {
                    throw new InvalidArgumentException('query must be a string.');
                }

                /**
                 * @var mixed $objective
                 */
                $objective = $args->objective ?? $config?->objective;
                if ($objective !== null) {
                    if (!is_string($objective) || trim($objective) === '' || strlen(trim($objective)) > 4096) {
                        throw new InvalidArgumentException('objective must contain between 1 and 4096 characters.');
                    }
                    $objective = trim($objective);
                }

                $options = ($config ?? new SearchOptions())->forTool($objective);

                return $this->exa->search($args->query, $options, $request);
            },
            true,
        );
    }

    /**
     * Create a tool that fetches page contents by URL.
     *
     * @param ContentsOptions|null $config Extraction options to use when the model calls the tool.
     * @param string $name Function name presented to the model and used for dispatch.
     * @param string $description Model-facing explanation of when to call the contents tool.
     */
    public function getContents(
        ?ContentsOptions $config = null,
        string $name = 'get_contents',
        string $description = 'Read pages whose URLs you already have.',
    ): Tool {
        return $this->registry[$name] = new Tool(
            $name,
            $description,
            $this->schema([
                'urls' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Absolute page URLs.'],
            ], ['urls']),
            function (stdClass $args) use ($config): SearchResponse {
                /**
                 * @var mixed $urls
                 */
                $urls = $args->urls ?? null;
                if (!is_array($urls) || !array_is_list($urls)) {
                    throw new InvalidArgumentException('urls must be a list of strings.');
                }

                $validated = array_filter($urls, is_string(...));
                if (count($validated) !== count($urls)) {
                    throw new InvalidArgumentException('urls must be a list of strings.');
                }

                return $this->exa->getContents(array_values($validated), $config);
            },
            false,
        );
    }

    /**
     * Dispatch a provider tool call using the registry or an explicit tool list.
     *
     * @internal
     * @param string $name Function name requested by the provider.
     * @param mixed $arguments Decoded provider-supplied arguments.
     * @param list<Tool>|null $tools Explicit tools to dispatch. Omit to use the registered tools.
     */
    public function run(string $name, mixed $arguments, ?array $tools): string
    {
        $tool = $tools === null
            ? $this->registry[$name] ?? null
            : array_find($tools, static fn(Tool $tool): bool => $tool->name === $name);

        return $tool?->run($arguments) ?? 'Error: unknown tool "' . $name . '"';
    }

    /**
     * Build the JSON Schema exposed as a tool’s argument contract.
     *
     * @param array<string, array<string, mixed>> $properties Schema definitions by argument name.
     * @param list<string> $required Argument names that are required.
     */
    private function schema(array $properties, array $required): stdClass
    {
        return (object) [
            'type' => 'object',
            'properties' => (object) $properties,
            'required' => $required,
            'additionalProperties' => false,
        ];
    }
}
