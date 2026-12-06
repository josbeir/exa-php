<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use Exa\Exception\ExaException;

/** A create-and-wait operation ended with a failed backtest. */
class BacktestFailedException extends ExaException
{
    public function __construct(
        public readonly Backtest $backtest,
    ) {
        parent::__construct($backtest->error ?? 'Exa Agent Monitor backtest ' . $backtest->id . ' failed.');
    }
}
