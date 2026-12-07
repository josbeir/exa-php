<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use Exa\DeletedResource;
use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Internal\Poller;
use Exa\Page;
use Exa\PageOptions;
use Exa\Transport\RequestOptions;
use Generator;

/**
 * Manage beta Agent Monitors.
 */
class MonitorsClient
{
    /**
     * Add tracked entities and read their current field values.
     */
    public readonly EntitiesClient $entities;

    /**
     * Read changes to tracked fields.
     */
    public readonly ChangesClient $changes;

    /**
     * Run field extraction over a historical data window.
     */
    public readonly BacktestsClient $backtests;

    /**
     * Initialize the Agent Monitor client and its subresources.
     *
     * @internal
     * @param Api $api Shared Exa request transport.
     * @param Poller $poller Polling implementation used to wait for terminal states.
     */
    public function __construct(
        private readonly Api $api,
        Poller $poller,
    ) {
        $this->entities = new EntitiesClient($api);
        $this->changes = new ChangesClient($api);
        $this->backtests = new BacktestsClient($api, $poller);
    }

    /**
     * Create an Agent Monitor and start its initial refresh.
     *
     * @param CreateMonitor $params Cadence, entities, and fields for the new monitor.
     * @param string|null $idempotencyKey Optional key to reuse when retrying the same creation request.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function create(
        CreateMonitor $params,
        ?string $idempotencyKey = null,
        ?RequestOptions $options = null,
    ): Monitor {
        if ($idempotencyKey !== null) {
            $options = new RequestOptions(
                $options?->timeoutMs,
                $options?->cancellation,
                $options->body ?? [],
                $options->query ?? [],
                ['Idempotency-Key' => $idempotencyKey, ...($options->headers ?? [])],
            );
        }

        return Monitor::fromWire($this->api->json(
            'POST',
            Beta::PATH,
            $params->jsonSerialize(),
            $options,
            betas: [Beta::PREVIEW],
        ));
    }

    /**
     * Get the monitor and its progress.
     *
     * @param string $monitorId ID of the monitor.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function get(string $monitorId, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json(
            'GET',
            Beta::PATH . '/' . rawurlencode($monitorId),
            options: $options,
            betas: [Beta::PREVIEW],
        ));
    }

    /**
     * Delete an Agent Monitor.
     *
     * @param string $monitorId ID of the monitor.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function delete(string $monitorId, ?RequestOptions $options = null): DeletedResource
    {
        return DeletedResource::fromWire($this->api->json(
            'DELETE',
            Beta::PATH . '/' . rawurlencode($monitorId),
            options: $options,
            betas: [Beta::PREVIEW],
        ));
    }

    /**
     * List one page of Agent Monitors.
     *
     * @param PageOptions|null $page Starting cursor, page size, and any filters supported by this endpoint.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Page<Monitor>
     */
    public function list(?PageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json(
                'GET',
                Beta::PATH,
                options: $options,
                query: $page?->query() ?? [],
                betas: [Beta::PREVIEW],
            ),
            Monitor::fromWire(...),
        );
    }

    /**
     * Iterate over Agent Monitors, fetching more pages as needed.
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
     * Collect Agent Monitors across all pages.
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
