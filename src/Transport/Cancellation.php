<?php

declare(strict_types=1);

namespace Exa\Transport;

use Exa\Exception\CancelledException;

/**
 * A caller-controlled signal that can be shared across requests.
 */
class Cancellation
{
    public private(set) bool $cancelled = false;

    /**
     * Signal cancellation. Calling this more than once has the same effect.
     */
    public function cancel(): void
    {
        $this->cancelled = true;
    }

    /**
     * Stop local work when cancellation has been requested.
     *
     * @throws CancelledException If cancellation has been signalled.
     */
    public function throwIfCancelled(): void
    {
        if ($this->cancelled) {
            throw new CancelledException('The Exa request was cancelled.');
        }
    }
}
