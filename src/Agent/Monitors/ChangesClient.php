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
 * Read the change feed for an Agent Monitor.
 */
class ChangesClient
{
    /**
     * Initialize the Agent Monitor change feed client.
     *
     * @internal
     * @param Api $api Shared Exa request transport.
     */
    public function __construct(
        private readonly Api $api,
    ) {}

    /**
     * List one page of changes.
     *
     * @param string $monitorId ID of the monitor.
     * @param PageOptions|null $page Cursor, page size, and optional since timestamp.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Page<Change>
     */
    public function list(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json(
                'GET',
                Beta::PATH . '/' . rawurlencode($monitorId) . '/changes',
                options: $options,
                query: $page?->query('since') ?? [],
                betas: [Beta::PREVIEW],
            ),
            Change::fromWire(...),
        );
    }

    /**
     * Iterate over changes, fetching more pages as needed.
     *
     * @param string $monitorId ID of the monitor.
     * @param PageOptions|null $page Starting cursor, page size, and optional since timestamp.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Generator<int, Change>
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
     * Collect changes across all pages.
     *
     * @param string $monitorId ID of the monitor.
     * @param PageOptions|null $page Starting cursor, page size, and optional since timestamp.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return list<Change>
     */
    public function getAll(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($monitorId, $page, $options), preserve_keys: false);
    }
}
