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
 * Manage scheduled Search Monitors.
 */
class MonitorsClient
{
    /**
     * Read the runs and output of a Search Monitor.
     */
    public readonly RunsClient $runs;

    /**
     * Initialize the Search Monitors client and its runs resource.
     *
     * @internal
     * @param Api $api Shared Exa request transport.
     */
    public function __construct(
        private readonly Api $api,
    ) {
        $this->runs = new RunsClient($api);
    }

    /**
     * Schedule a new Search Monitor.
     *
     * @param CreateMonitor $params Search, schedule, and webhook settings.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function create(CreateMonitor $params, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json('POST', '/monitors', $params->jsonSerialize(), $options));
    }

    /**
     * Retrieve a monitor by ID.
     *
     * @param string $id ID of the Search Monitor.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function get(string $id, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json('GET', $this->path($id), options: $options));
    }

    /**
     * Update a monitor.
     *
     * @param string $id ID of the Search Monitor.
     * @param UpdateMonitor $params Fields to update. Use Omitted::Value to leave a field untouched.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function update(string $id, UpdateMonitor $params, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json('PATCH', $this->path($id), $params->jsonSerialize(), $options));
    }

    /**
     * Delete a monitor and return its last state.
     *
     * @param string $id ID of the Search Monitor.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function delete(string $id, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json('DELETE', $this->path($id), options: $options));
    }

    /**
     * Trigger a run immediately.
     *
     * @param string $id ID of the Search Monitor.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function trigger(string $id, ?RequestOptions $options = null): TriggerResponse
    {
        $response = $this->api->json('POST', $this->path($id) . '/trigger', options: $options);

        return new TriggerResponse(($response->triggered ?? false) === true);
    }

    /**
     * Build the path for an individual Search Monitor.
     *
     * @param string $id ID of the Search Monitor.
     */
    private function path(string $id): string
    {
        return '/monitors/' . rawurlencode($id);
    }

    /**
     * List one page of Search Monitors.
     *
     * @param PageOptions|null $page Starting cursor, page size, and any filters supported by this endpoint.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Page<Monitor>
     */
    public function list(?PageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json('GET', '/monitors', options: $options, query: $page?->query('status') ?? []),
            Monitor::fromWire(...),
        );
    }

    /**
     * Iterate over Search Monitors, fetching more pages as needed.
     *
     * @param PageOptions|null $page Starting cursor, page size, and any filters supported by this endpoint.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Generator<int, Monitor>
     */
    public function listAll(?PageOptions $page = null, ?RequestOptions $options = null): Generator
    {
        yield from Pagination::all(fn(?RequestOptions $request): Page => $this->list($page, $request), $page, $options);
    }

    /**
     * Collect Search Monitors across all pages.
     *
     * @param PageOptions|null $page Starting cursor, page size, and any filters supported by this endpoint.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return list<Monitor>
     */
    public function getAll(?PageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($page, $options), preserve_keys: false);
    }
}
