<?php

declare(strict_types=1);

namespace Exa\Tests\Unit\Internal;

use Exa\Agent\WaitOptions;
use Exa\Exception\CancelledException;
use Exa\Exception\TimeoutException;
use Exa\Internal\Poller;
use Exa\Transport\Cancellation;
use Exa\Transport\RequestOptions;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PollerTest extends TestCase
{
    public function testPollingUsesMonotonicBudgetAndASeparatePerRequestDeadline(): void
    {
        $now = 0.0;
        $clock = static function () use (&$now): float {
            return $now;
        };
        $sleep = static function (int $milliseconds) use (&$now): void {
            $now += $milliseconds;
        };
        $seen = [];
        $poller = new Poller($clock, $sleep);
        try {
            $poller->until(
                static function (?RequestOptions $request) use (&$seen): bool {
                    $seen[] = $request?->timeoutMs;

                    return false;
                },
                static fn(): bool => false,
                new WaitOptions(40, 100),
                new RequestOptions(50),
            );
            self::fail('Expected polling deadline.');
        } catch (TimeoutException) {
            self::assertSame([50, 50, 20], $seen);
        }
    }

    public function testPollingCanBeCancelledBetweenCalls(): void
    {
        $cancel = new Cancellation();
        $poller = new Poller(sleep: static function () use ($cancel): void {
            $cancel->cancel();
        });
        $this->expectException(CancelledException::class);
        $poller->until(
            static fn(): bool => false,
            static fn(): bool => false,
            new WaitOptions(),
            new RequestOptions(cancellation: $cancel),
        );
    }

    public function testPollingRejectsATerminalResultAfterTheDeadline(): void
    {
        $now = 0.0;
        $poller = new Poller(clock: static function () use (&$now): float {
            return $now;
        });
        $this->expectException(TimeoutException::class);
        $poller->until(
            static function () use (&$now): string {
                $now = 25.0;

                return 'completed';
            },
            static fn(string $status): bool => $status === 'completed',
            new WaitOptions(timeoutMs: 20),
            null,
        );
    }

    public function testPollingRejectsATerminalResultAfterCancellation(): void
    {
        $cancellation = new Cancellation();
        $this->expectException(CancelledException::class);
        new Poller()->until(
            static function () use ($cancellation): string {
                $cancellation->cancel();

                return 'completed';
            },
            static fn(string $status): bool => $status === 'completed',
            new WaitOptions(),
            new RequestOptions(cancellation: $cancellation),
        );
    }

    public function testInvalidPollingSettings(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new WaitOptions(intervalMs: 0);
    }
}
