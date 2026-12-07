<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Page;
use Exa\PageOptions;
use Exa\Transport\RequestOptions;
use Generator;

/**
 * Inspect executions of a Search Monitor.
 */
class RunsClient
{
    /**
     * Initialize the Search Monitor runs client.
     *
     * @internal
     * @param Api $api Shared Exa request transport.
     */
    public function __construct(
        private readonly Api $api,
    ) {}

    /**
     * Retrieve a specific monitor run.
     *
     * @param string $monitorId ID of the monitor.
     * @param string $runId ID of the run.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function get(string $monitorId, string $runId, ?RequestOptions $options = null): MonitorRun
    {
        $path = '/monitors/' . rawurlencode($monitorId) . '/runs/' . rawurlencode($runId);

        return MonitorRun::fromWire($this->api->json('GET', $path, options: $options));
    }

    /**
     * List one page of runs for a Search Monitor.
     *
     * @param string $monitorId ID of the monitor.
     * @param PageOptions|null $page Starting cursor, page size, and any filters supported by this endpoint.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Page<MonitorRun>
     */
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

    /**
     * Iterate over runs for a Search Monitor, fetching more pages as needed.
     *
     * @param string $monitorId ID of the monitor.
     * @param PageOptions|null $page Starting cursor, page size, and any filters supported by this endpoint.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Generator<int, MonitorRun>
     */
    public function listAll(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): Generator
    {
        yield from Pagination::all(
            fn(?RequestOptions $request): Page => $this->list($monitorId, $page, $request),
            $page,
            $options,
        );
    }

    /**
     * Collect runs for a Search Monitor across all pages.
     *
     * @param string $monitorId ID of the monitor.
     * @param PageOptions|null $page Starting cursor, page size, and any filters supported by this endpoint.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return list<MonitorRun>
     */
    public function getAll(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($monitorId, $page, $options), preserve_keys: false);
    }
}
