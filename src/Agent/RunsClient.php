<?php

declare(strict_types=1);

namespace Exa\Agent;

use Exa\DeletedResource;
use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Internal\Poller;
use Exa\Internal\Sse;
use Exa\Internal\Wire;
use Exa\Page;
use Exa\PageOptions;
use Exa\Transport\RequestOptions;
use Exa\Transport\Stream;
use Exa\Transport\StreamingResponse;
use Generator;
use JsonException;

/**
 * Start, inspect, and manage Exa Agent runs.
 */
class RunsClient
{
    public const string MAX_EFFORT_BETA = 'agent-max-effort-2026-07-27';

    /**
     * Access stored run events.
     */
    public readonly EventsClient $events;

    /**
     * Initialize the Agent runs client and its events resource.
     *
     * @internal
     * @param Api $api Shared Exa request transport.
     * @param Poller $poller Polling implementation used to wait for terminal states.
     */
    public function __construct(
        private readonly Api $api,
        private readonly Poller $poller,
    ) {
        $this->events = new EventsClient($api);
    }

    /**
     * Start a run and return its initial state.
     *
     * @param CreateRun $params Research task, inputs, and output configuration.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function create(CreateRun $params, ?RequestOptions $options = null): Run
    {
        return Run::fromWire($this->api->json(
            'POST',
            '/agent/runs',
            $params->jsonSerialize(),
            $options,
            betas: $this->betas($params),
        ));
    }

    /**
     * Start an Agent run and receive its events as they arrive.
     *
     * @param CreateRun $params Research task, inputs, and output configuration.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Stream<RunEvent> A lazy stream of events emitted by the new run.
     */
    public function createStream(CreateRun $params, ?RequestOptions $options = null): Stream
    {
        return new Stream(
            fn(): StreamingResponse => $this->api->open(
                '/agent/runs',
                $params->jsonSerialize(),
                $options,
                $this->betas($params),
            ),
            $this->readEvents(...),
        );
    }

    /**
     * Retrieve a run and any available output.
     *
     * @param string $runId ID of the run.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function get(string $runId, ?RequestOptions $options = null): Run
    {
        return Run::fromWire($this->api->json('GET', $this->path($runId), options: $options));
    }

    /**
     * List one page of Agent runs.
     *
     * @param PageOptions|null $page Starting cursor, page size, and any filters supported by this endpoint.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Page<Run>
     */
    public function list(?PageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json('GET', '/agent/runs', options: $options, query: $page?->query() ?? []),
            Run::fromWire(...),
        );
    }

    /**
     * Iterate over Agent runs, fetching more pages as needed.
     *
     * @param PageOptions|null $page Starting cursor, page size, and any filters supported by this endpoint.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Generator<int, Run>
     */
    public function listAll(?PageOptions $page = null, ?RequestOptions $options = null): Generator
    {
        yield from Pagination::all(fn(?RequestOptions $request): Page => $this->list($page, $request), $page, $options);
    }

    /**
     * Collect Agent runs across all pages.
     *
     * @param PageOptions|null $page Starting cursor, page size, and any filters supported by this endpoint.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return list<Run>
     */
    public function getAll(?PageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($page, $options), preserve_keys: false);
    }

    /**
     * Cancel a run.
     *
     * @param string $runId ID of the run.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function cancel(string $runId, ?RequestOptions $options = null): Run
    {
        return Run::fromWire($this->api->json('POST', $this->path($runId) . '/cancel', options: $options));
    }

    /**
     * Request a graceful stop so the Agent can return partial results.
     *
     * @param string $runId ID of the run.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function stop(string $runId, ?RequestOptions $options = null): Run
    {
        return Run::fromWire($this->api->json('POST', $this->path($runId) . '/stop', options: $options));
    }

    /**
     * Delete a stored run.
     *
     * @param string $runId ID of the run.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function delete(string $runId, ?RequestOptions $options = null): DeletedResource
    {
        return DeletedResource::fromWire($this->api->json('DELETE', $this->path($runId), options: $options));
    }

    /**
     * Wait until the run completes, fails, or is cancelled.
     *
     * @param string $runId ID of the run.
     * @param WaitOptions|null $wait Polling settings, defaulting to a one-second interval and a one-hour deadline.
     * @param RequestOptions|null $options Overrides used on each status request.
     */
    public function pollUntilFinished(string $runId, ?WaitOptions $wait = null, ?RequestOptions $options = null): Run
    {
        return $this->poller->until(
            fn(?RequestOptions $request): Run => $this->get($runId, $request),
            static fn(Run $run): bool => in_array($run->status, ['completed', 'failed', 'cancelled'], strict: true),
            $wait ?? new WaitOptions(),
            $options,
        );
    }

    /**
     * Start a run and wait for its completed output.
     *
     * @param CreateRun $params Research task, inputs, and output configuration.
     * @param WaitOptions|null $wait Polling settings, defaulting to a one-second interval and a two-minute deadline.
     * @param RequestOptions|null $options Overrides for creation and the subsequent status requests.
     * @throws RunFailedException If the run failed.
     * @throws RunCancelledException If the run was cancelled by Exa.
     */
    public function createAndWait(CreateRun $params, ?WaitOptions $wait = null, ?RequestOptions $options = null): Run
    {
        $run = $this->create($params, $options);
        $terminal = $this->pollUntilFinished($run->id, $wait ?? new WaitOptions(timeoutMs: 120_000), $options);

        return match ($terminal->status) {
            'failed' => throw new RunFailedException($terminal),
            'cancelled' => throw new RunCancelledException($terminal),
            default => $terminal,
        };
    }

    /**
     * Decode named events from the Agent response.
     *
     * @param StreamingResponse $response Open HTTP response providing incremental bytes.
     * @return Generator<int, RunEvent>
     */
    private function readEvents(StreamingResponse $response): Generator
    {
        foreach (Sse::frames($response->chunks()) as $frame) {
            if ($frame['event'] === null) {
                continue;
            }
            try {
                /**
                 * @var mixed $data
                 */
                $data = Wire::decode($frame['data']);
            } catch (JsonException) {
                $data = $frame['data'];
            }
            yield RunEvent::fromStream($frame['event'], $frame['id'], $data);
        }
    }

    /**
     * Build the path for an individual Agent run.
     *
     * @param string $id Run ID to encode as a URL segment.
     */
    private function path(string $id): string
    {
        return '/agent/runs/' . rawurlencode($id);
    }

    /**
     * Select the opt-ins required for this run.
     *
     * @param CreateRun $params Run settings containing effort and explicit beta opt-ins.
     * @return list<string>
     */
    private function betas(CreateRun $params): array
    {
        return (
            in_array($params->effort, [AgentEffort::Max, 'max'], strict: true)
                ? [...$params->betas, self::MAX_EFFORT_BETA]
                : $params->betas
        );
    }
}
