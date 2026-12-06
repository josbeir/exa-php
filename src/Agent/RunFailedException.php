<?php

declare(strict_types=1);

namespace Exa\Agent;

use Exa\Exception\ExaException;
use Exa\Internal\Wire;

/** A create-and-wait operation ended with a failed Agent run. */
class RunFailedException extends ExaException
{
    public function __construct(
        public readonly Run $run,
    ) {
        parent::__construct(Wire::string($run->error?->message ?? null) ?? 'Exa Agent run ' . $run->id . ' failed.');
    }
}
