<?php

declare(strict_types=1);

namespace Exa\Agent;

use Exa\Exception\ExaException;

/**
 * A create-and-wait operation ended with a cancelled Agent run.
 */
class RunCancelledException extends ExaException
{
    /**
     * Create an exception with the cancelled run.
     *
     * @param Run $run Cancelled run returned by Exa.
     */
    public function __construct(
        public readonly Run $run,
    ) {
        parent::__construct('Exa Agent run ' . $run->id . ' was cancelled.');
    }
}
