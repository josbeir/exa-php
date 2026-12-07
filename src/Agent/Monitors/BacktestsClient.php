<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use Exa\Agent\WaitOptions;
use Exa\Internal\Api;
use Exa\Internal\Poller;
use Exa\Transport\RequestOptions;

/**
 * Start and inspect one-shot Agent Monitor backtests.
 */
class BacktestsClient
{
    /**
     * Initialize the Agent Monitor backtest client.
     *
     * @internal
     * @param Api $api Shared Exa request transport.
     * @param Poller $poller Polling implementation used to wait for terminal states.
     */
    public function __construct(
        private readonly Api $api,
        private readonly Poller $poller,
    ) {}

    /**
     * Start a backtest.
     *
     * @param CreateBacktest $params Entities, fields, and historical window to backtest.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function create(CreateBacktest $params, ?RequestOptions $options = null): Backtest
    {
        return Backtest::fromWire($this->api->json(
            'POST',
            Beta::PATH . '/backtest',
            $params->jsonSerialize(),
            $options,
            betas: [Beta::PREVIEW],
        ));
    }

    /**
     * Get the status and results of a backtest.
     *
     * @param string $id ID of the backtest.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function get(string $id, ?RequestOptions $options = null): Backtest
    {
        return Backtest::fromWire($this->api->json(
            'GET',
            Beta::PATH . '/backtest/' . rawurlencode($id),
            options: $options,
            betas: [Beta::PREVIEW],
        ));
    }

    /**
     * Wait until the backtest leaves the running state.
     *
     * @param string $id ID of the backtest.
     * @param WaitOptions|null $wait Polling settings. The default interval is two seconds.
     * @param RequestOptions|null $options Overrides used on each status request.
     */
    public function pollUntilFinished(string $id, ?WaitOptions $wait = null, ?RequestOptions $options = null): Backtest
    {
        return $this->poller->until(
            fn(?RequestOptions $request): Backtest => $this->get($id, $request),
            static fn(Backtest $backtest): bool => $backtest->status !== 'running',
            $wait ?? new WaitOptions(intervalMs: 2000),
            $options,
        );
    }

    /**
     * Start a backtest and wait for its results.
     *
     * @param CreateBacktest $params Entities, fields, and historical window to backtest.
     * @param WaitOptions|null $wait Polling settings. The default interval is two seconds.
     * @param RequestOptions|null $options Overrides for creation and the subsequent status requests.
     * @throws BacktestFailedException When the backtest fails.
     */
    public function createAndWait(
        CreateBacktest $params,
        ?WaitOptions $wait = null,
        ?RequestOptions $options = null,
    ): Backtest {
        $initial = $this->create($params, $options);
        $terminal = $initial->status === 'running' ? $this->pollUntilFinished($initial->id, $wait, $options) : $initial;
        if ($terminal->status === 'failed') {
            throw new BacktestFailedException($terminal);
        }

        return $terminal;
    }
}
