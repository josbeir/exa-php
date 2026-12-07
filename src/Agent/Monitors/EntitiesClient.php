<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Page;
use Exa\PageOptions;
use Exa\Transport\RequestOptions;
use Generator;

/**
 * Manage entities tracked by an Agent Monitor.
 */
class EntitiesClient
{
    /**
     * Initialize the Agent Monitor entity client.
     *
     * @internal
     * @param Api $api Shared Exa request transport.
     */
    public function __construct(
        private readonly Api $api,
    ) {}

    /**
     * Add entities to an existing Agent Monitor.
     *
     * @param string $monitorId ID of the Agent Monitor to add entities to.
     * @param list<Entity> $entities Additional entities to resolve and track.
     * @param RequestOptions|null $options Overrides for this API request.
     */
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

    /**
     * List one page of entities and their current field values.
     *
     * @param string $monitorId ID of the monitor.
     * @param PageOptions|null $page Cursor, page size, and optional since timestamp.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Page<EntityView>
     */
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

    /**
     * Iterate over entities and their current field values, fetching more pages as needed.
     *
     * @param string $monitorId ID of the monitor.
     * @param PageOptions|null $page Starting cursor, page size, and optional since timestamp.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Generator<int, EntityView>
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
     * Collect entities and their current field values across all pages.
     *
     * @param string $monitorId ID of the monitor.
     * @param PageOptions|null $page Starting cursor, page size, and optional since timestamp.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return list<EntityView>
     */
    public function getAll(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($monitorId, $page, $options), preserve_keys: false);
    }
}
