<?php

declare(strict_types=1);

namespace Exa\Monitors;

/** Indicates whether the server accepted the requested monitor run. */
readonly class TriggerResponse
{
    public function __construct(
        public bool $triggered,
    ) {}
}
