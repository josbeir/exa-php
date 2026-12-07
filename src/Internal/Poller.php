<?php

declare(strict_types=1);

namespace Exa\Internal;

use Closure;
use Exa\Agent\WaitOptions;
use Exa\Exception\TimeoutException;
use Exa\Transport\Cancellation;
use Exa\Transport\RequestOptions;

/**
 * Polls a resource with a monotonic deadline.
 *
 * @internal
 */
final readonly class Poller
{
    /**
     * Configure the monotonic clock and wait strategy for polling.
     *
     * @param Closure(): float|null $clock Monotonic time in milliseconds.
     * @param Closure(int): void|null $sleep A sleep duration in milliseconds.
     * @param int|null $defaultTimeoutMs Default per-request SDK deadline in milliseconds.
     */
    public function __construct(
        private ?Closure $clock = null,
        private ?Closure $sleep = null,
        private ?int $defaultTimeoutMs = null,
    ) {}

    /**
     * Poll until the resource reaches a terminal state or the deadline elapses.
     *
     * @template T
     * @param Closure(?RequestOptions): T $fetch Callback that retrieves the current resource.
     * @param Closure(T): bool $terminal Predicate for a terminal state.
     * @param WaitOptions $wait Polling interval and overall SDK deadline.
     * @param RequestOptions|null $request Overrides for this API request.
     * @return T
     */
    public function until(Closure $fetch, Closure $terminal, WaitOptions $wait, ?RequestOptions $request): mixed
    {
        $now = $this->clock ?? static fn(): float => hrtime(true) / 1e6;
        $deadline = $now() + $wait->timeoutMs;
        $cancellation = $request?->cancellation;
        do {
            $remaining = $this->remaining($deadline, $now, $cancellation);
            $options = new RequestOptions(
                min($request->timeoutMs ?? $this->defaultTimeoutMs ?? 2_147_483_647, max(1, (int) ceil($remaining))),
                $cancellation,
                $request->body ?? [],
                $request->query ?? [],
                $request->headers ?? [],
            );
            $result = $fetch($options);
            $remaining = $this->remaining($deadline, $now, $cancellation);
            if ($terminal($result)) {
                return $result;
            }

            $delay = min($wait->intervalMs, (int) ceil($remaining));
            while ($delay > 0) {
                $cancellation?->throwIfCancelled();
                $interval = min($delay, 50);
                $delay -= $interval;
                if ($this->sleep instanceof Closure) {
                    ($this->sleep)($interval);
                    continue;
                }

                usleep($interval * 1000);
            }
        } while (true);
    }

    /**
     * Check cancellation and calculate the remaining polling budget.
     *
     * @param float $deadline Monotonic polling deadline in milliseconds.
     * @param Closure(): float $now Current monotonic time provider.
     * @param Cancellation|null $cancellation Cancellation signal shared with the caller.
     */
    private function remaining(float $deadline, Closure $now, ?Cancellation $cancellation): float
    {
        $cancellation?->throwIfCancelled();
        $remaining = $deadline - $now();
        if ($remaining <= 0) {
            throw new TimeoutException('The Exa polling deadline elapsed.', 408);
        }

        return $remaining;
    }
}
