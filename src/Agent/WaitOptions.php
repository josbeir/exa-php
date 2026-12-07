<?php

declare(strict_types=1);

namespace Exa\Agent;

use InvalidArgumentException;

/**
 * Settings for polling an Agent run or Agent Monitor backtest.
 */
readonly class WaitOptions
{
    /**
     * Set the interval and deadline for polling.
     *
     * @param int $intervalMs Time between polls.
     * @param int $timeoutMs SDK polling deadline in milliseconds. Configure in-flight timeouts in your HTTP client.
     * @throws InvalidArgumentException If the interval or deadline is less than one millisecond.
     */
    public function __construct(
        public int $intervalMs = 1000,
        public int $timeoutMs = 3_600_000,
    ) {
        if ($intervalMs < 1 || $timeoutMs < 1) {
            throw new InvalidArgumentException('Polling interval and timeout must be positive.');
        }
    }
}
