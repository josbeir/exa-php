<?php

declare(strict_types=1);

namespace Exa\Agent;

use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Page;
use Exa\PageOptions;
use Exa\Transport\RequestOptions;

/**
 * Retrieve the events stored for an Agent run.
 */
class EventsClient
{
    /**
     * Initialize the stored run events client.
     *
     * @internal
     * @param Api $api Shared Exa request transport.
     */
    public function __construct(
        private readonly Api $api,
    ) {}

    /**
     * List one page of stored events for an Agent run.
     *
     * @param string $runId ID of the run.
     * @param PageOptions|null $page Starting cursor, page size, and any filters supported by this endpoint.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Page<RunEvent>
     */
    public function list(string $runId, ?PageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json(
                'GET',
                '/agent/runs/' . rawurlencode($runId) . '/events',
                options: $options,
                query: $page?->query() ?? [],
            ),
            RunEvent::fromWire(...),
        );
    }
}
