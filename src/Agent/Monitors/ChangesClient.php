<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Page;
use Exa\PageOptions;
use Exa\Transport\RequestOptions;
use Generator;

/** Read the change feed for an Agent Monitor. */
class ChangesClient
{
    /** @internal */
    public function __construct(
        private readonly Api $api,
    ) {}

    /** @return Page<Change> One page of results. */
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

    /** @return Generator<int, Change> Items across all pages. */
    public function listAll(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): Generator
    {
        yield from Pagination::all(
            fn(?RequestOptions $request): Page => $this->list($monitorId, $page, $request),
            $page,
            $options,
        );
    }

    /** @return list<Change> All items collected into one list. */
    public function getAll(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($monitorId, $page, $options), preserve_keys: false);
    }
}
