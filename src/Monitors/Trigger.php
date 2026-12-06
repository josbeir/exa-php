<?php

declare(strict_types=1);

namespace Exa\Monitors;

/** The schedule for a Search Monitor, such as an interval of 1d. */
readonly class Trigger
{
    public function __construct(
        public string $period,
        public string $type = 'interval',
    ) {}
}
