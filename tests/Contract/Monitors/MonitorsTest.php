<?php

declare(strict_types=1);

namespace Exa\Tests\Contract\Monitors;

use Exa\Agent\Monitors\BacktestFailedException;
use Exa\Agent\Monitors\CreateBacktest;
use Exa\Agent\Monitors\CreateMonitor as CreateAgentMonitor;
use Exa\Agent\Monitors\Entity;
use Exa\Agent\Monitors\Field;
use Exa\Agent\WaitOptions;
use Exa\ClientOptions;
use Exa\Exa;
use Exa\Monitors\CreateMonitor;
use Exa\Monitors\MonitorSearch;
use Exa\Monitors\Trigger;
use Exa\Monitors\UpdateMonitor;
use Exa\Monitors\Webhook;
use Exa\PageOptions;
use Exa\Tests\Support\QueueClient;
use PHPUnit\Framework\TestCase;
use stdClass;

final class MonitorsTest extends TestCase
{
    public function testSearchMonitorRoutes(): void
    {
        $monitor = '{"id":"monitor","status":"active","webhookSecret":"test-secret"}';
        $run = '{"id":"run","status":"completed","monitorId":"monitor"}';
        $http = new QueueClient()
            ->enqueue($monitor)
            ->enqueue($monitor)
            ->enqueue($monitor)
            ->enqueue('{"data":[' . $monitor . '],"hasMore":false}')
            ->enqueue('{"triggered":true}')
            ->enqueue($run)
            ->enqueue('{"data":[' . $run . '],"hasMore":false}')
            ->enqueue($monitor);
        $monitors = new Exa('key', new ClientOptions(httpClient: $http))->monitors;
        $created = $monitors->create(
            new CreateMonitor(
                new MonitorSearch('updates'),
                new Webhook('https://example.test/hook', ['monitor.run.completed']),
                trigger: new Trigger('1d'),
            ),
        );
        self::assertSame('POST', $http->last()->getMethod());
        self::assertSame('/monitors', $http->last()->getUri()->getPath());
        /**
         * @var mixed $search
         */
        $search = $http->json()->search;
        self::assertInstanceOf(stdClass::class, $search);
        self::assertSame('updates', $search->query);
        /**
         * @var mixed $trigger
         */
        $trigger = $http->json()->trigger;
        self::assertInstanceOf(stdClass::class, $trigger);
        self::assertSame('1d', $trigger->period);
        self::assertSame('test-secret', $created->webhookSecret);
        self::assertSame('active', $monitors->get('monitor')->jsonSerialize()->status ?? null);
        $monitors->update('monitor', new UpdateMonitor(name: null, trigger: null));
        self::assertSame('PATCH', $http->last()->getMethod());
        self::assertEquals((object) ['name' => null, 'trigger' => null], $http->json());
        self::assertCount(1, $monitors->getAll(new PageOptions(status: 'active')));
        self::assertSame('status=active', $http->last()->getUri()->getQuery());
        self::assertTrue($monitors->trigger('monitor')->triggered);
        self::assertSame('/monitors/monitor/trigger', $http->last()->getUri()->getPath());
        self::assertSame('completed', $monitors->runs->get('monitor', 'run')->jsonSerialize()->status ?? null);
        self::assertSame('/monitors/monitor/runs/run', $http->last()->getUri()->getPath());
        self::assertCount(1, $monitors->runs->getAll('monitor'));
        self::assertSame('/monitors/monitor/runs', $http->last()->getUri()->getPath());
        self::assertSame('monitor', $monitors->delete('monitor')->id);
        self::assertSame('DELETE', $http->last()->getMethod());
    }

    public function testAgentMonitorRoutes(): void
    {
        $monitor = '{"id":"monitor","status":"creating"}';
        $http = new QueueClient()
            ->enqueue($monitor)
            ->enqueue($monitor)
            ->enqueue('{"data":[' . $monitor . '],"hasMore":false}')
            ->enqueue($monitor)
            ->enqueue('{"data":[{"id":"entity","name":"Example"}],"version":2,"hasMore":false}')
            ->enqueue('{"data":[{"id":"change","version":2}],"version":2,"hasMore":false}')
            ->enqueue('{"id":"monitor","deleted":true}');
        $monitors = new Exa('key', new ClientOptions(httpClient: $http))->agent->monitors;
        $entity = new Entity('Example', 'example.test', 'Example entity');
        $params = new CreateAgentMonitor('1d', [$entity], [new Field('name', 'Company name', 'string')]);
        self::assertSame('creating', $monitors->create($params, 'retry-token')->jsonSerialize()->status ?? null);
        self::assertSame('retry-token', $http->last()->getHeaderLine('Idempotency-Key'));
        self::assertSame('agent-monitors-2026-08-04', $http->last()->getHeaderLine('Exa-Beta'));
        self::assertSame('/agent/monitors', $http->last()->getUri()->getPath());
        /**
         * @var mixed $entities
         */
        $entities = $http->json()->entities;
        self::assertIsArray($entities);
        self::assertInstanceOf(stdClass::class, $entities[0] ?? null);
        self::assertSame('example.test', $entities[0]->domain);
        self::assertSame('monitor', $monitors->get('monitor')->id);
        self::assertCount(1, $monitors->getAll());
        self::assertSame('monitor', $monitors->entities->add('monitor', [$entity])->id);
        self::assertSame('/agent/monitors/monitor/entities', $http->last()->getUri()->getPath());
        $entities = $monitors->entities->getAll('monitor', new PageOptions(since: '2026-01-01'));
        self::assertSame('Example', $entities[0]->jsonSerialize()->name ?? null);
        self::assertSame('since=2026-01-01', $http->last()->getUri()->getQuery());
        $changes = $monitors->changes->getAll('monitor');
        self::assertSame(2, $changes[0]->jsonSerialize()->version ?? null);
        self::assertSame('/agent/monitors/monitor/changes', $http->last()->getUri()->getPath());
        self::assertTrue($monitors->delete('monitor')->deleted);
    }

    public function testBacktestPollingAndFailure(): void
    {
        $http = new QueueClient()
            ->enqueue('{"id":"backtest","status":"running"}')
            ->enqueue('{"id":"backtest","status":"completed","data":[{"name":"Example"}]}')
            ->enqueue('{"id":"backtest","status":"failed","error":"No sources"}');
        $client = new Exa('key', new ClientOptions(httpClient: $http))->agent->monitors->backtests;
        $params = new CreateBacktest(
            [new Entity('Example', 'example.test')],
            [new Field('name', 'Company name')],
            '2026-01-01',
            '2026-01-31',
        );
        self::assertSame(
            'completed',
            $client->createAndWait($params, new WaitOptions(1, 1000))->jsonSerialize()->status ?? null,
        );
        self::assertSame('/agent/monitors/backtest', $http->requests[0]->getUri()->getPath());
        self::assertSame('/agent/monitors/backtest/backtest', $http->last()->getUri()->getPath());
        $this->expectException(BacktestFailedException::class);
        $client->createAndWait($params);
    }
}
