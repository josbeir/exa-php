<?php

declare(strict_types=1);

namespace Exa\Tools\OpenAI;

use Exa\Contents\ContentsOptions;
use Exa\Internal\Wire;
use Exa\Search\SearchOptions;
use Exa\Tools\Tool;
use Exa\Tools\ToolFormat;
use Exa\Tools\Tools;
use Exa\Transport\RequestOptions;
use JsonException;
use stdClass;

/**
 * Tools for OpenAI Chat Completions and Responses.
 */
class OpenAITools
{
    /**
     * Build tools and handle function calls for the Responses API.
     */
    public readonly ResponsesTools $responses;

    /**
     * Bind both OpenAI tool formats to the shared registry.
     *
     * @internal
     * @param Tools $tools Registry of Exa tools that can execute provider calls.
     */
    public function __construct(
        private readonly Tools $tools,
    ) {
        $this->responses = new ResponsesTools($tools);
    }

    /**
     * Build a Chat Completions web search tool.
     *
     * @param SearchOptions|null $config Search options to use when the model calls the tool.
     * @param RequestOptions|null $request Overrides for this API request.
     */
    public function webSearch(?SearchOptions $config = null, ?RequestOptions $request = null): Tool
    {
        return $this->tools->webSearch($config, request: $request)->for(ToolFormat::OpenAIChat);
    }

    /**
     * Build a Chat Completions page contents tool.
     *
     * @param ContentsOptions|null $config Extraction options to use when the model calls the tool.
     */
    public function getContents(?ContentsOptions $config = null): Tool
    {
        return $this->tools->getContents($config)->for(ToolFormat::OpenAIChat);
    }

    /**
     * Execute tool calls in a Chat Completions message or Responses response.
     *
     * @param stdClass|array<array-key, mixed> $message Decoded chat message, Responses response, or list of response output items.
     * @param list<Tool>|null $tools Explicit tools to dispatch. Omit to use the registered tools.
     * @return list<array{role: 'tool', tool_call_id: string, content: string}|array{type: 'function_call_output', call_id: string, output: string}>
     */
    public function handleToolCalls(stdClass|array $message, ?array $tools = null): array
    {
        $record = Tool::object($message);
        if (($record->output ?? null) !== null || is_array($message) && array_is_list($message)) {
            return $this->responses->handleToolCalls($message, $tools);
        }

        $items = Tool::records($record->tool_calls ?? null);
        $results = [];
        foreach ($items as $call) {
            $function = Tool::object($call->function ?? null);
            if (
                !is_string($call->id ?? null)
                || !is_string($function->name ?? null)
                || !is_string($function->arguments ?? null)
            ) {
                continue;
            }

            $results[] = [
                'role' => 'tool',
                'tool_call_id' => $call->id,
                'content' => $this->tools->run($function->name, self::decodeArguments($function->arguments), $tools),
            ];
        }

        return $results;
    }

    /**
     * Decode provider arguments or return the malformed value for tool error handling.
     *
     * @internal
     * @param string $arguments Provider-supplied JSON argument string.
     */
    public static function decodeArguments(string $arguments): mixed
    {
        try {
            return Wire::decode($arguments);
        } catch (JsonException) {
            return $arguments;
        }
    }
}
