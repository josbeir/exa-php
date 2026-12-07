<?php

declare(strict_types=1);

namespace Exa\Transport;

use Exa\Exception\TimeoutException;

/**
 * The deadline and cancellation signal available to a streaming adapter.
 */
class RequestContext
{
    private ?float $deadline;

    /**
     * Start tracking the deadline and cancellation for an HTTP request.
     *
     * @param int|null $timeoutMs Time budget in milliseconds.
     * @param Cancellation|null $cancellation Cancellation signal shared with the caller.
     */
    public function __construct(
        private readonly ?int $timeoutMs,
        public readonly ?Cancellation $cancellation,
    ) {
        $this->deadline = $timeoutMs === null ? null : (hrtime(true) / 1e9) + ($timeoutMs / 1000);
    }

    /**
     * Remaining time in seconds, or null when the deadline has been cleared.
     */
    public function remainingSeconds(): ?float
    {
        return $this->deadline === null ? null : max(0.0, $this->deadline - (hrtime(true) / 1e9));
    }

    /**
     * Clear the startup deadline after the response stream opens.
     */
    public function streamStarted(): void
    {
        $this->deadline = null;
    }

    /**
     * Check whether cancellation or the SDK deadline requires stopping the request.
     *
     * @throws TimeoutException When the deadline elapses.
     */
    public function check(): void
    {
        $this->cancellation?->throwIfCancelled();
        if ($this->remainingSeconds() === 0.0) {
            throw new TimeoutException(
                'The Exa request exceeded its ' . ($this->timeoutMs ?? 0) . ' ms deadline.',
                408,
            );
        }
    }
}
