<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Parameters for creating a scheduled Search Monitor.
 */
readonly class CreateMonitor implements JsonSerializable
{
    /**
     * Configure the search, schedule, and delivery for a new Search Monitor.
     *
     * @param MonitorSearch $search Query and extraction settings for each run.
     * @param Webhook $webhook Destination for run notifications.
     * @param string|null $name Optional display name.
     * @param Trigger|null $trigger Recurring schedule. Omit for the server default.
     * @param stdClass|null $outputSchema Optional JSON Schema for synthesized output.
     * @param stdClass|null $metadata An object of application-supplied key-value pairs.
     */
    public function __construct(
        public MonitorSearch $search,
        public Webhook $webhook,
        public ?string $name = null,
        public ?Trigger $trigger = null,
        public ?stdClass $outputSchema = null,
        public ?stdClass $metadata = null,
    ) {}

    /**
     * Convert the monitor configuration to Exa's wire format.
     */
    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}
