<?php

declare(strict_types=1);

namespace Exa\Tests\Contract;

use Closure;
use Exa\ClientOptions;
use Exa\Exa;
use Exa\Tests\Support\FixtureTransport;
use Exa\Tests\Support\QueueClient;
use PHPUnit\Framework\TestCase;

final class DocumentationTest extends TestCase
{
    public function testSearchExample(): void
    {
        $http = new QueueClient()->enqueue('{"results":[{"url":"https://example.test","highlights":["Excerpt"]}]}');
        $this->expectOutputString("https://example.test\nExcerpt\n");
        $this->runExample('search', new Exa('key', new ClientOptions(httpClient: $http)));
    }

    public function testStreamingExample(): void
    {
        $stream = new FixtureTransport([
            "data: {\"choices\":[{\"delta\":{\"content\":\"Answer\"}}]}\n\ndata: [DONE]\n\n",
        ]);
        $this->expectOutputString('Answer');
        $this->runExample('stream-answer', new Exa('key', new ClientOptions(streamingTransport: $stream)));
        self::assertSame(1, $stream->closeCount);
    }

    private function runExample(string $name, Exa $exa): void
    {
        /**
         * @var mixed $example
         */
        $example = require __DIR__ . '/../../docs/examples/' . $name . '.php';
        self::assertInstanceOf(Closure::class, $example);
        $example($exa);
    }
}
