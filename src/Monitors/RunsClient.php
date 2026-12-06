<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Page;
use Exa\PageOptions;
use Exa\Transport\RequestOptions;
use Generator;

/** Inspect executions of a Search Monitor. */
class RunsClient
{
    /** @internal */
    public function __construct(
        private readonly Api $api,
    ) {}

    /** Retrieve a specific monitor run. */
    public function get(string $monitorId, string $runId, ?RequestOptions $options = null): MonitorRun
    {
        $path = '/monitors/' . rawurlencode($monitorId) . '/runs/' . rawurlencode($runId);

        return MonitorRun::fromWire($this->api->json('GET', $path, options: $options));
    }

    /** @return Page<MonitorRun> One page of results. */
    public function list(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json(
                'GET',
                '/monitors/' . rawurlencode($monitorId) . '/runs',
                options: $options,
                query: $page?->query() ?? [],
            ),
            MonitorRun::fromWire(...),
        );
    }

    /** @return Generator<int, MonitorRun> Items across all pages. */
    public function listAll(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): Generator
    {
        yield from Pagination::all(
            fn(?RequestOptions $request): Page => $this->list($monitorId, $page, $request),
            $page,
            $options,
        );
    }

    /** @return list<MonitorRun> All items collected into one list. */
    public function getAll(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($monitorId, $page, $options), preserve_keys: false);
    }
}
