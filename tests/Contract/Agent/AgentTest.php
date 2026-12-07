<?php

declare(strict_types=1);

namespace Exa\Tests\Contract\Agent;

use Exa\Agent\AgentEffort;
use Exa\Agent\CreateRun;
use Exa\Agent\RunCancelledException;
use Exa\Agent\RunFailedException;
use Exa\Agent\WaitOptions;
use Exa\ClientOptions;
use Exa\Exa;
use Exa\Exception\ProtocolException;
use Exa\PageOptions;
use Exa\Tests\Support\FixtureTransport;
use Exa\Tests\Support\QueueClient;
use Exa\Transport\RequestOptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AgentTest extends TestCase
{
    public function testRunEndpointsAndEvents(): void
    {
        $http = new QueueClient()
            ->enqueue('{"id":"run","status":"queued"}')
            ->enqueue('{"id":"run","status":"completed","output":{"structured":{"x":1}}}')
            ->enqueue('{"data":[{"event":"agent.completed","id":"e","data":{}}],"hasMore":false}')
            ->enqueue('{"id":"run","status":"cancelled"}')
            ->enqueue('{"id":"run","status":"running"}')
            ->enqueue('{"id":"run","deleted":true,"object":"agent_run.deleted"}');
        $runs = new Exa('key', new ClientOptions(httpClient: $http))->agent->runs;
        $run = $runs->create(new CreateRun('research', effort: AgentEffort::Max, betas: ['extra']));
        self::assertSame('queued', $run->status);
        self::assertSame('POST', $http->last()->getMethod());
        self::assertSame('/agent/runs', $http->last()->getUri()->getPath());
        self::assertSame('extra,agent-max-effort-2026-07-27', $http->last()->getHeaderLine('exa-beta'));
        self::assertSame('max', $http->json()->effort);
        $run = $runs->get('run/id');
        self::assertSame(1, $run->output->structured->x ?? null);
        self::assertSame('completed', $run->jsonSerialize()->status ?? null);
        self::assertSame('/agent/runs/run%2Fid', $http->last()->getUri()->getPath());
        self::assertSame(
            'agent.completed',
            $runs->events->list('run', new PageOptions(limit: 2))->data[0]->event ?? null,
        );
        self::assertSame('/agent/runs/run/events', $http->last()->getUri()->getPath());
        self::assertSame('limit=2', $http->last()->getUri()->getQuery());
        self::assertSame('cancelled', $runs->cancel('run')->status);
        self::assertSame('/agent/runs/run/cancel', $http->last()->getUri()->getPath());
        self::assertSame('running', $runs->stop('run')->status);
        self::assertSame('/agent/runs/run/stop', $http->last()->getUri()->getPath());
        self::assertTrue($runs->delete('run')->deleted);
        self::assertSame('DELETE', $http->last()->getMethod());
    }

    public function testPaginationUsesServerCursorAndKeepsOtherOptions(): void
    {
        $http = new QueueClient()
            ->enqueue('{"data":[{"id":"one","status":"future-status"}],"hasMore":true,"nextCursor":"next"}')
            ->enqueue('{"data":[{"id":"two","status":"queued"}],"hasMore":false}');
        $runs = new Exa('key', new ClientOptions(httpClient: $http))->agent->runs;
        $all = $runs->getAll(
            new PageOptions(cursor: 'original', limit: 1),
            new RequestOptions(query: ['cursor' => 'start'], headers: ['x-test' => 'yes']),
        );
        self::assertSame('future-status', $all[0]->status ?? null);
        self::assertSame('two', $all[1]->id ?? null);
        self::assertSame('cursor=start&limit=1', $http->requests[0]->getUri()->getQuery());
        self::assertSame('cursor=next&limit=1', $http->last()->getUri()->getQuery());
        self::assertSame('yes', $http->last()->getHeaderLine('x-test'));
    }

    public function testRepeatedCursorStopsPagination(): void
    {
        $http = new QueueClient()->enqueue('{"data":[],"hasMore":true,"nextCursor":"repeat"}');
        $runs = new Exa('key', new ClientOptions(httpClient: $http))->agent->runs;
        $this->expectException(ProtocolException::class);
        $runs->getAll(new PageOptions(cursor: 'repeat'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function malformedPages(): iterable
    {
        yield 'missing data' => ['{"hasMore":false}', 'data'];
        yield 'non-object item' => ['{"data":[{"id":"run","status":"queued"},null],"hasMore":false}', 'data'];
        yield 'missing hasMore' => ['{"data":[]}', 'hasMore'];
        yield 'non-boolean hasMore' => ['{"data":[],"hasMore":"true"}', 'hasMore'];
        yield 'non-string cursor' => ['{"data":[],"hasMore":true,"nextCursor":42}', 'nextCursor'];
    }

    #[DataProvider('malformedPages')]
    public function testMalformedPageFailsExplicitly(string $body, string $field): void
    {
        $http = new QueueClient()->enqueue($body);
        $this->expectException(ProtocolException::class);
        $this->expectExceptionMessageIsOrContains('response field ' . $field);
        new Exa('key', new ClientOptions(httpClient: $http))->agent->runs->list();
    }

    public function testListAllFailsWhenTheNextCursorIsMissing(): void
    {
        $http = new QueueClient()->enqueue('{"data":[],"hasMore":true,"nextCursor":null}');
        $this->expectException(ProtocolException::class);
        $this->expectExceptionMessageIsOrContains('did not advance the pagination cursor');
        new Exa('key', new ClientOptions(httpClient: $http))->agent->runs->getAll();
    }

    public function testAgentStreamsNamedEvents(): void
    {
        $transport = new FixtureTransport([
            "id: 1\nevent: run.started\ndata: {\n",
            "data: \"status\":\"running\"}\n\nevent: run.notice\ndata: notice\n\n",
        ]);
        $runs = new Exa('key', new ClientOptions(streamingTransport: $transport))->agent->runs;
        $events = iterator_to_array($runs->createStream(new CreateRun('research'))->getIterator());
        self::assertSame('run.started', $events[0]->event ?? null);
        self::assertSame('running', $events[0]->data->status ?? null);
        self::assertSame('notice', $events[1]->data->value ?? null);
        self::assertSame('notice', $events[1]->payload());
        self::assertSame('notice', $events[1]->jsonSerialize()->data->value ?? null);
        self::assertSame('1', $events[0]->jsonSerialize()->id ?? null);
        self::assertSame(1, $transport->closeCount);
        self::assertSame('/agent/runs', $transport->request?->getUri()->getPath());
    }

    public function testStoredAndLiveEventsExposeTheSameJsonPayloads(): void
    {
        $http = new QueueClient()->enqueue(
            '{"data":[{"event":"run.notice","data":false},{"event":"run.notice","data":[1,true]},'
            . '{"event":"run.notice","data":null}],"hasMore":false,"nextCursor":null}',
        );
        $transport = new FixtureTransport([
            "event: run.notice\ndata: false\n\nevent: run.notice\ndata: [1,true]\n\nevent: run.notice\ndata: null\n\n",
        ]);
        $runs = new Exa('key', new ClientOptions(httpClient: $http, streamingTransport: $transport))->agent->runs;
        $stored = $runs->events->list('run')->data;
        $live = iterator_to_array($runs->createStream(new CreateRun('research'))->getIterator());

        self::assertSame([false, [1, true], null], [
            $stored[0]->payload(),
            $stored[1]->payload(),
            $stored[2]->payload(),
        ]);
        self::assertSame([false, [1, true], null], [$live[0]->payload(), $live[1]->payload(), $live[2]->payload()]);
        self::assertNull($stored[0]->data);
        self::assertFalse($live[0]->data->value ?? null);
    }

    public function testCreateAndWaitOnlySendsBodyOnCreation(): void
    {
        $http = new QueueClient()
            ->enqueue('{"id":"run","status":"queued"}')
            ->enqueue('{"id":"run","status":"running"}')
            ->enqueue('{"id":"run","status":"completed"}');
        $runs = new Exa('key', new ClientOptions(httpClient: $http))->agent->runs;
        $result = $runs->createAndWait(
            new CreateRun('research'),
            new WaitOptions(1, 1000),
            new RequestOptions(body: ['extra' => true], headers: ['x-test' => 'yes']),
        );
        self::assertSame('completed', $result->status);
        self::assertSame('GET', $http->last()->getMethod());
        self::assertSame('', (string) $http->last()->getBody());
        self::assertSame('yes', $http->last()->getHeaderLine('x-test'));
        self::assertStringContainsString('"extra":true', (string) $http->requests[0]->getBody());
    }

    /**
     * @return iterable<array{string, class-string<\Throwable>}>
     */
    public static function terminalErrors(): iterable
    {
        yield ['failed', RunFailedException::class];
        yield ['cancelled', RunCancelledException::class];
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('terminalErrors')]
    public function testCreateAndWaitRaisesTerminalErrors(string $status, string $exception): void
    {
        $http = new QueueClient()
            ->enqueue('{"id":"run","status":"queued"}')
            ->enqueue('{"id":"run","status":"' . $status . '","error":{"message":"Failed to run"}}');
        $this->expectException($exception);
        new Exa('key', new ClientOptions(httpClient: $http))->agent->runs->createAndWait(new CreateRun('research'));
    }
}
