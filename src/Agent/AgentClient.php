<?php

declare(strict_types=1);

namespace Exa\Agent;

use Exa\Agent\Monitors\MonitorsClient;
use Exa\Internal\Api;
use Exa\Internal\Poller;

/**
 * Access Agent runs and beta Agent Monitors.
 */
readonly class AgentClient
{
    /**
     * Start, inspect, and manage Agent runs.
     */
    public RunsClient $runs;

    /**
     * Manage Agent Monitors and their tracked entities.
     */
    public MonitorsClient $monitors;

    /**
     * Initialize the Agent run and monitor clients.
     *
     * @internal
     * @param Api $api Shared Exa request transport.
     * @param Poller $poller Polling implementation used to wait for terminal states.
     */
    public function __construct(Api $api, Poller $poller)
    {
        $this->runs = new RunsClient($api, $poller);
        $this->monitors = new MonitorsClient($api, $poller);
    }
}
