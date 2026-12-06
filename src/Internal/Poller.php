<?php

declare(strict_types=1);

namespace Exa\Internal;

use Closure;
use Exa\Agent\WaitOptions;
use Exa\Exception\TimeoutException;
use Exa\Transport\Cancellation;
use Exa\Transport\RequestOptions;

/** @internal Polls a resource with a monotonic deadline. */
final readonly class Poller
{
    /**
     * @param Closure(): float|null $clock Monotonic time in milliseconds.
     * @param Closure(int): void|null $sleep A sleep duration in milliseconds.
     */
    public function __construct(
        private ?Closure $clock = null,
        private ?Closure $sleep = null,
        private ?int $defaultTimeoutMs = null,
    ) {}

    /**
     * @template T
     * @param Closure(?RequestOptions): T $fetch
     * @param Closure(T): bool $terminal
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

    /** @param Closure(): float $now */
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
