<?php

declare(strict_types=1);

namespace Exa\Tools\Anthropic;

use Exa\Contents\ContentsOptions;
use Exa\Search\SearchOptions;
use Exa\Tools\Tool;
use Exa\Tools\ToolFormat;
use Exa\Tools\Tools;
use Exa\Transport\RequestOptions;
use stdClass;

/**
 * Tools and tool-use handling for the Anthropic Messages API.
 */
class AnthropicTools
{
    /**
     * Bind Anthropic tools to the shared registry.
     *
     * @internal
     * @param Tools $tools Registry of Exa tools that can execute provider calls.
     */
    public function __construct(
        private readonly Tools $tools,
    ) {}

    /**
     * Build an Anthropic web search tool.
     *
     * @param SearchOptions|null $config Search options to use when the model calls the tool.
     * @param RequestOptions|null $request Overrides for this API request.
     */
    public function webSearch(?SearchOptions $config = null, ?RequestOptions $request = null): Tool
    {
        return $this->tools->webSearch($config, request: $request)->for(ToolFormat::Anthropic);
    }

    /**
     * Build an Anthropic page contents tool.
     *
     * @param ContentsOptions|null $config Extraction options to use when the model calls the tool.
     */
    public function getContents(?ContentsOptions $config = null): Tool
    {
        return $this->tools->getContents($config)->for(ToolFormat::Anthropic);
    }

    /**
     * Execute tool-use blocks and return the corresponding tool-result blocks.
     *
     * @param stdClass|array<string, mixed> $message Decoded Anthropic message containing tool-use blocks.
     * @param list<Tool>|null $tools Explicit tools to dispatch. Omit to use the registered tools.
     * @return list<array{type: 'tool_result', tool_use_id: string, content: string}>
     */
    public function handleToolUse(stdClass|array $message, ?array $tools = null): array
    {
        $items = Tool::records(((object) $message)->content ?? null);
        $results = [];
        foreach ($items as $call) {
            if (
                ($call->type ?? null) !== 'tool_use'
                || !is_string($call->id ?? null)
                || !is_string($call->name ?? null)
            ) {
                continue;
            }

            $results[] = [
                'type' => 'tool_result',
                'tool_use_id' => $call->id,
                'content' => $this->tools->run($call->name, $call->input ?? null, $tools),
            ];
        }

        return $results;
    }
}
