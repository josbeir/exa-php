<?php

declare(strict_types=1);

namespace Exa\Tests\Contract\Tools;

use Exa\ClientOptions;
use Exa\Contents\ContentsOptions;
use Exa\Exa;
use Exa\Search\SearchOptions;
use Exa\Tests\Support\QueueClient;
use PHPUnit\Framework\TestCase;
use stdClass;

final class ToolsTest extends TestCase
{
    public function testNeutralToolAndSearchDefaults(): void
    {
        $response = file_get_contents(__DIR__ . '/../../Fixture/Search/result.json');
        self::assertIsString($response);
        $http = new QueueClient()
            ->enqueue($response)
            ->enqueue('{"results":[{"url":"https://example.test","text":"full content"}]}')
            ->enqueue('{"results":[]}')
            ->enqueue('{"results":[]}');
        $exa = new Exa('key', new ClientOptions(httpClient: $http, warnings: false));
        $neutral = $exa->tools->webSearch(new SearchOptions(numResults: 4), name: 'custom_search');
        self::assertSame('custom_search', $neutral->jsonSerialize()->name ?? null);
        self::assertSame(['query', 'objective'], $neutral->jsonSchema->required ?? null);
        $formatted = $neutral->run(['query' => 'Research', 'objective' => ' find facts ']);
        self::assertStringContainsString('Note: Filters were relaxed.', $formatted);
        self::assertStringContainsString('Summary: A summary.', $formatted);
        self::assertStringContainsString('An excerpt.', $formatted);
        self::assertStringNotContainsString('Review this setting.', $formatted);
        self::assertSame(4, $http->json()->numResults);
        /**
         * @var mixed $contents
         */
        $contents = $http->json()->contents;
        self::assertInstanceOf(stdClass::class, $contents);
        self::assertTrue($contents->highlights);
        self::assertSame('find facts', $http->json()->objective);
        self::assertStringStartsWith('Error:', $neutral->run(['query' => 'research', 'objective' => ' ']));
        self::assertStringStartsWith('Error:', $neutral->run('bad'));
    }

    public function testProviderSpecificTools(): void
    {
        $http = new QueueClient()
            ->enqueue('{"results":[{"url":"https://example.test","text":"full content"}]}')
            ->enqueue('{"results":[]}')
            ->enqueue('{"results":[]}');
        $exa = new Exa('key', new ClientOptions(httpClient: $http, warnings: false));

        $chat = $exa->openai->getContents(new ContentsOptions(text: true));
        self::assertSame('get_contents', $chat->jsonSerialize()->function->name ?? null);
        $messages = $exa->openai->handleToolCalls([
            'tool_calls' => [
                [
                    'id' => 'one',
                    'function' => ['name' => 'get_contents', 'arguments' => '{"urls":["https://example.test"]}'],
                ],
                ['id' => 'two', 'function' => ['name' => 'get_contents', 'arguments' => '{']],
                ['id' => 'three', 'function' => ['name' => 'other', 'arguments' => '{}']],
                ['not_a_call' => true],
            ],
        ]);
        self::assertSame('one', $messages[0]['tool_call_id'] ?? null);
        self::assertStringContainsString('full content', $messages[0]['content'] ?? '');
        self::assertStringStartsWith('Error:', $messages[1]['content'] ?? '');
        self::assertSame('Error: unknown tool "other"', $messages[2]['content'] ?? null);
        self::assertSame('/contents', $http->last()->getUri()->getPath());
        self::assertTrue($http->json()->text);

        $responses = $exa->openai->responses->webSearch();
        self::assertFalse($responses->jsonSerialize()->strict ?? null);
        $calls = $exa->openai->handleToolCalls([
            'output' => [
                [
                    'type' => 'function_call',
                    'call_id' => 'four',
                    'name' => 'web_search',
                    'arguments' => '{"query":"news"}',
                ],
                ['type' => 'message', 'content' => 'ignored'],
            ],
        ], [$responses]);
        self::assertSame(
            [['type' => 'function_call_output', 'call_id' => 'four', 'output' => 'No search results found.']],
            $calls,
        );

        $anthropic = $exa->anthropic->getContents();
        self::assertSame('get_contents', $anthropic->jsonSerialize()->name ?? null);
        self::assertSame(['urls'], $anthropic->jsonSerialize()->input_schema->required ?? null);
        $result = $exa->anthropic->handleToolUse([
            'content' => [
                [
                    'type' => 'tool_use',
                    'id' => 'a',
                    'name' => 'get_contents',
                    'input' => ['urls' => ['https://example.test']],
                ],
                ['type' => 'tool_use', 'id' => 'b', 'name' => 'get_contents', 'input' => ['urls' => [1]]],
                ['type' => 'text', 'text' => 'ignored'],
            ],
        ]);
        self::assertSame('No contents found.', $result[0]['content'] ?? null);
        self::assertStringStartsWith('Error:', $result[1]['content'] ?? '');
        self::assertSame('function', $exa->openai->webSearch()->jsonSerialize()->type ?? null);
        self::assertSame('function', $exa->openai->responses->getContents()->jsonSerialize()->type ?? null);
        self::assertSame('web_search', $exa->anthropic->webSearch()->jsonSerialize()->name ?? null);
    }
}
