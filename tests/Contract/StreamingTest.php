<?php

declare(strict_types=1);

namespace Exa\Tests\Contract;

use Exa\ClientOptions;
use Exa\Exa;
use Exa\Exception\ExaException;
use Exa\Exception\ProtocolException;
use Exa\Search\SearchOptions;
use Exa\Search\SearchType;
use Exa\Tests\Support\FixtureTransport;
use Exa\Transport\RequestOptions;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;

final class StreamingTest extends TestCase
{
    public function testSearchStreamingIsLazyAndClosesOnMidstreamError(): void
    {
        $body = file_get_contents(__DIR__ . '/../Fixture/Search/midstream-error.sse');
        self::assertIsString($body);
        $transport = new FixtureTransport(str_split(str_replace("\n", replace: "\r\n", subject: $body), length: 3));
        $exa = new Exa('key', new ClientOptions(streamingTransport: $transport));
        $stream = $exa->streamSearch('query', request: new RequestOptions(headers: ['Accept' => 'application/json']));
        self::assertNull($transport->request);
        $seen = [];
        try {
            foreach ($stream as $chunk) {
                $seen[] = $chunk->content;
            }
            self::fail('Expected stream error.');
        } catch (ExaException $exaException) {
            self::assertSame(['first'], $seen);
            self::assertSame('search-failure', $exaException->requestId);
            self::assertSame(1, $transport->closeCount);
            self::assertSame('text/event-stream', $transport->request?->getHeaderLine('Accept'));
        }
    }

    public function testAnswerChunksAndEarlyClose(): void
    {
        $transport = new FixtureTransport([
            "\xEF\xBB\xBFdata: {\"citations\":[{\"url\":\"https://example.test\"}]}\n\n",
            "data: {\"choices\":[{\"delta\":{\"content\":\"next\"}}]}\n\n",
            "data: {\"costDollars\":{\"total\":0.01}}\n\ndata: [DONE]\n\n",
        ]);
        $stream = new Exa('key', new ClientOptions(streamingTransport: $transport))->streamAnswer('question');
        $iterator = $stream->getIterator();
        $iterator->rewind();
        self::assertSame('https://example.test', $iterator->current()->citations[0]->url ?? null);
        $stream->close();
        $iterator->next();
        self::assertFalse($iterator->valid());
        self::assertSame(1, $transport->chunkCount);
        self::assertSame(1, $transport->closeCount);
        $this->expectException(LogicException::class);
        iterator_to_array($stream->getIterator());
    }

    public function testNativeSearchEventsExposeSynthesisAndSources(): void
    {
        $body = file_get_contents(__DIR__ . '/../Fixture/Search/native-stream.sse');
        self::assertIsString($body);
        $transport = new FixtureTransport(str_split($body, length: 11));
        $chunks = iterator_to_array(
            new Exa('key', new ClientOptions(streamingTransport: $transport))
                ->streamSearch('query')
                ->getIterator(),
        );

        self::assertSame(
            ['results', 'text-delta', 'stream-reset', 'text-delta', 'grounding', 'done', null],
            array_column($chunks, 'type'),
        );
        self::assertSame('https://example.test/source', $chunks[0]->results[0]->url ?? null);
        self::assertSame('source notice', $chunks[0]->notices[0]->message ?? null);
        self::assertSame('Draft.', $chunks[1]->content);
        self::assertSame('Final.', $chunks[3]->content);
        self::assertSame('https://example.test/cited', $chunks[3]->citations[0]->url ?? null);
        self::assertSame('content', $chunks[4]->grounding[0]->field ?? null);
        self::assertSame('Final.', $chunks[5]->output->content ?? null);
        self::assertSame(42.5, $chunks[5]->searchTime);
        self::assertSame(0.01, $chunks[6]->costDollars->total ?? null);
        self::assertSame(1, $transport->closeCount);
    }

    public function testSearchStreamWithoutCompletionMarkerFailsAfterPartialOutput(): void
    {
        $transport = new FixtureTransport([
            "data: {\"type\":\"text-delta\",\"delta\":\"partial\"}\n\n",
            "data: [DONE]\n",
        ]);
        $stream = new Exa('key', new ClientOptions(streamingTransport: $transport))->streamSearch('query');
        $iterator = $stream->getIterator();
        $iterator->rewind();
        self::assertSame('partial', $iterator->current()?->content);

        try {
            $iterator->next();
            self::fail('Expected an incomplete Search stream error.');
        } catch (ProtocolException $protocolException) {
            self::assertSame('stream-id', $protocolException->requestId);
            self::assertSame(1, $transport->closeCount);
        }
    }

    public function testJsonFallbackAndCost(): void
    {
        $transport = new FixtureTransport(
            [
                '{"results":[{"url":"https://example.test"}],"output":{"content":"synthesis"},'
                    . '"warnings":[{"message":"warning"}],"costDollars":{"total":0}}',
            ],
            contentType: 'application/problem+json',
        );
        $exa = new Exa('key', new ClientOptions(streamingTransport: $transport, warnings: false));
        $chunks = iterator_to_array($exa->streamSearch('query')->getIterator());
        self::assertCount(3, $chunks);
        self::assertSame('https://example.test', $chunks[0]->citations[0]->url ?? null);
        self::assertSame($chunks[0]->citations, $chunks[0]->results);
        self::assertSame('warning', $chunks[1]->warnings[0]->message ?? null);
        self::assertSame('synthesis', $chunks[1]->output->content ?? null);
        self::assertSame(0, $chunks[2]->costDollars->total ?? null);
    }

    public function testInitialHttpErrorClosesTheStream(): void
    {
        $transport = new FixtureTransport(['{"error":"unauthorized"}'], status: 401);
        try {
            iterator_to_array(
                new Exa('key', new ClientOptions(streamingTransport: $transport))
                    ->streamSearch('query')
                    ->getIterator(),
            );
            self::fail('Expected HTTP error.');
        } catch (ExaException $exaException) {
            self::assertSame(401, $exaException->statusCode);
            self::assertSame(1, $transport->closeCount);
        }
    }

    public function testAnswerStreamMapsTaggedErrors(): void
    {
        $transport = new FixtureTransport([
            "data: invalid-json\n\n",
            "data: {\"tag\":\"ERROR\",\"payload\":{\"error\":{\"code\":422,\"message\":\"Invalid answer\"}}}\n\n",
        ]);
        $exa = new Exa('key', new ClientOptions(streamingTransport: $transport));
        try {
            foreach ($exa->streamAnswer('question') as $chunk) {
                self::fail('Unexpected chunk: ' . ($chunk->content ?? ''));
            }
            self::fail('Expected a tagged Answer error.');
        } catch (ExaException $exaException) {
            self::assertSame(422, $exaException->statusCode);
            self::assertSame('stream-id', $exaException->requestId);
            self::assertSame('Invalid answer', $exaException->getMessage());
            self::assertSame(1, $transport->closeCount);
        }
    }

    public function testStreamingRequiresAnExplicitAdapter(): void
    {
        $this->expectException(LogicException::class);
        iterator_to_array(
            new Exa('key')
                ->streamSearch('query')
                ->getIterator(),
        );
    }

    public function testLiteRejectsStreaming(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Exa('key')->streamSearch('query', new SearchOptions(type: SearchType::Lite));
    }
}
