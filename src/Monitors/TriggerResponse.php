<?php

declare(strict_types=1);

namespace Exa\Monitors;

/**
 * Indicates whether the server accepted the requested monitor run.
 */
readonly class TriggerResponse
{
    /**
     * Represent the acknowledgement of a trigger request.
     *
     * @param bool $triggered Whether Exa accepted the request to start a run.
     */
    public function __construct(
        public bool $triggered,
    ) {}
}
