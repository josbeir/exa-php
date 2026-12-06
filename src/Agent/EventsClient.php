<?php

declare(strict_types=1);

namespace Exa\Agent;

use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Page;
use Exa\PageOptions;
use Exa\Transport\RequestOptions;

/** Retrieve the events stored for an Agent run. */
class EventsClient
{
    /** @internal */
    public function __construct(
        private readonly Api $api,
    ) {}

    /** @return Page<RunEvent> */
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
