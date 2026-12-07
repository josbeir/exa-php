<?php

declare(strict_types=1);

namespace Exa\Tools\OpenAI;

use Exa\Contents\ContentsOptions;
use Exa\Search\SearchOptions;
use Exa\Tools\Tool;
use Exa\Tools\ToolFormat;
use Exa\Tools\Tools;
use Exa\Transport\RequestOptions;
use stdClass;

/**
 * Tools and call handling for the OpenAI Responses API.
 */
class ResponsesTools
{
    /**
     * Bind Responses API tools to the shared registry.
     *
     * @internal
     * @param Tools $tools Registry of Exa tools that can execute provider calls.
     */
    public function __construct(
        private readonly Tools $tools,
    ) {}

    /**
     * Build a Responses web search tool.
     *
     * @param SearchOptions|null $config Search options to use when the model calls the tool.
     * @param RequestOptions|null $request Overrides for this API request.
     */
    public function webSearch(?SearchOptions $config = null, ?RequestOptions $request = null): Tool
    {
        return $this->tools->webSearch($config, request: $request)->for(ToolFormat::OpenAIResponses);
    }

    /**
     * Build a Responses page contents tool.
     *
     * @param ContentsOptions|null $config Extraction options to use when the model calls the tool.
     */
    public function getContents(?ContentsOptions $config = null): Tool
    {
        return $this->tools->getContents($config)->for(ToolFormat::OpenAIResponses);
    }

    /**
     * Execute the response's function calls and return continuation items.
     *
     * @param stdClass|array<array-key, mixed> $response A decoded response or a list of output items.
     * @param list<Tool>|null $tools Explicit tools to dispatch. Omit to use the registered tools.
     * @return list<array{type: 'function_call_output', call_id: string, output: string}>
     */
    public function handleToolCalls(stdClass|array $response, ?array $tools = null): array
    {
        $record = Tool::object($response);
        $items = Tool::records($record->output ?? $response);
        $results = [];
        foreach ($items as $call) {
            if (
                ($call->type ?? null) !== 'function_call'
                || !is_string($call->call_id ?? null)
                || !is_string($call->name ?? null)
                || !is_string($call->arguments ?? null)
            ) {
                continue;
            }

            $results[] = [
                'type' => 'function_call_output',
                'call_id' => $call->call_id,
                'output' => $this->tools->run($call->name, OpenAITools::decodeArguments($call->arguments), $tools),
            ];
        }

        return $results;
    }
}
