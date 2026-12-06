<?php

declare(strict_types=1);

namespace Exa\Agent;

use Exa\Agent\Monitors\MonitorsClient;
use Exa\Internal\Api;
use Exa\Internal\Poller;

/** Access Agent runs and beta Agent Monitors. */
readonly class AgentClient
{
    public RunsClient $runs;

    public MonitorsClient $monitors;

    /** @internal */
    public function __construct(Api $api, Poller $poller)
    {
        $this->runs = new RunsClient($api, $poller);
        $this->monitors = new MonitorsClient($api, $poller);
    }
}
