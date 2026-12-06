<?php

declare(strict_types=1);

namespace Exa\Internal;

use Closure;
use Exa\Agent\WaitOptions;
use Exa\Exception\TimeoutException;
use Exa\Transport\RequestOptions;

/** @internal Polls a resource with a monotonic deadline. */
final class Poller
{
    /**
     * @param Closure(): float|null $clock Monotonic time in milliseconds.
     * @param Closure(int): void|null $sleep A sleep duration in milliseconds.
     */
    public function __construct(
        private readonly ?Closure $clock = null,
        private readonly ?Closure $sleep = null,
        private readonly ?int $defaultTimeoutMs = null,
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
        do {
            $request?->cancellation?->throwIfCancelled();
            $remaining = $deadline - $now();
            if ($remaining <= 0) {
                throw new TimeoutException('The Exa polling deadline elapsed.', 408);
            }

            $options = new RequestOptions(
                min($request?->timeoutMs ?? $this->defaultTimeoutMs ?? 2_147_483_647, max(1, (int) ceil($remaining))),
                $request?->cancellation,
                $request?->body ?? [],
                $request?->query ?? [],
                $request?->headers ?? [],
            );
            $result = $fetch($options);
            if ($terminal($result)) {
                return $result;
            }

            $delay = max(0, min($wait->intervalMs, (int) ceil($deadline - $now())));
            while ($delay > 0) {
                $request?->cancellation?->throwIfCancelled();
                $interval = min($delay, 50);
                if ($this->sleep === null) {
                    usleep($interval * 1000);
                } else {
                    ($this->sleep)($interval);
                }
                $delay -= $interval;
            }
        } while (true);
    }
}
