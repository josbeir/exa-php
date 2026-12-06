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

/** Manage beta Agent Monitors. */
class MonitorsClient
{
    public readonly EntitiesClient $entities;

    public readonly ChangesClient $changes;

    public readonly BacktestsClient $backtests;

    /** @internal */
    public function __construct(
        private readonly Api $api,
        Poller $poller,
    ) {
        $this->entities = new EntitiesClient($api);
        $this->changes = new ChangesClient($api);
        $this->backtests = new BacktestsClient($api, $poller);
    }

    /** Create an Agent Monitor and start its initial refresh. */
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

    /** Get the monitor and its progress. */
    public function get(string $monitorId, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json(
            'GET',
            Beta::PATH . '/' . rawurlencode($monitorId),
            options: $options,
            betas: [Beta::PREVIEW],
        ));
    }

    /** Delete an Agent Monitor. */
    public function delete(string $monitorId, ?RequestOptions $options = null): DeletedResource
    {
        return DeletedResource::fromWire($this->api->json(
            'DELETE',
            Beta::PATH . '/' . rawurlencode($monitorId),
            options: $options,
            betas: [Beta::PREVIEW],
        ));
    }

    /** @return Page<Monitor> One page of results. */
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
