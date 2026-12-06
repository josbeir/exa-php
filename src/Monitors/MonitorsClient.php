<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Page;
use Exa\PageOptions;
use Exa\Transport\RequestOptions;
use Generator;

/** Manage scheduled Search Monitors. */
class MonitorsClient
{
    public readonly RunsClient $runs;

    /** @internal */
    public function __construct(
        private readonly Api $api,
    ) {
        $this->runs = new RunsClient($api);
    }

    /** Schedule a new Search Monitor. */
    public function create(CreateMonitor $params, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json('POST', '/monitors', $params->jsonSerialize(), $options));
    }

    /** Retrieve a monitor by ID. */
    public function get(string $id, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json('GET', $this->path($id), options: $options));
    }

    /** Update a monitor. */
    public function update(string $id, UpdateMonitor $params, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json('PATCH', $this->path($id), $params->jsonSerialize(), $options));
    }

    /** Delete a monitor and return its last state. */
    public function delete(string $id, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json('DELETE', $this->path($id), options: $options));
    }

    /** Trigger a run immediately. */
    public function trigger(string $id, ?RequestOptions $options = null): TriggerResponse
    {
        $response = $this->api->json('POST', $this->path($id) . '/trigger', options: $options);

        return new TriggerResponse(($response->triggered ?? false) === true);
    }

    private function path(string $id): string
    {
        return '/monitors/' . rawurlencode($id);
    }

    /** @return Page<Monitor> One page of results. */
    public function list(?PageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json('GET', '/monitors', options: $options, query: $page?->query('status') ?? []),
            Monitor::fromWire(...),
        );
    }

    /** @return Generator<int, Monitor> Items across all pages. */
    public function listAll(?PageOptions $page = null, ?RequestOptions $options = null): Generator
    {
        yield from Pagination::all(fn(?RequestOptions $request): Page => $this->list($page, $request), $page, $options);
    }

    /** @return list<Monitor> All items collected into one list. */
    public function getAll(?PageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($page, $options), preserve_keys: false);
    }
}
