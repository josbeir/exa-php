<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Page;
use Exa\PageOptions;
use Exa\Transport\RequestOptions;
use Generator;

/** Manage entities tracked by an Agent Monitor. */
class EntitiesClient
{
    /** @internal */
    public function __construct(
        private readonly Api $api,
    ) {}

    /** @param list<Entity> $entities Additional entities to resolve and track. */
    public function add(string $monitorId, array $entities, ?RequestOptions $options = null): Monitor
    {
        $path = Beta::PATH . '/' . rawurlencode($monitorId) . '/entities';

        return Monitor::fromWire($this->api->json(
            'POST',
            $path,
            (object) ['entities' => $entities],
            $options,
            betas: [Beta::PREVIEW],
        ));
    }

    /** @return Page<EntityView> One page of results. */
    public function list(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json(
                'GET',
                Beta::PATH . '/' . rawurlencode($monitorId) . '/entities',
                options: $options,
                query: $page?->query('since') ?? [],
                betas: [Beta::PREVIEW],
            ),
            EntityView::fromWire(...),
        );
    }

    /** @return Generator<int, EntityView> Items across all pages. */
    public function listAll(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): Generator
    {
        yield from Pagination::all(
            fn(?RequestOptions $request): Page => $this->list($monitorId, $page, $request),
            $page,
            $options,
        );
    }

    /** @return list<EntityView> All items collected into one list. */
    public function getAll(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($monitorId, $page, $options), preserve_keys: false);
    }
}
