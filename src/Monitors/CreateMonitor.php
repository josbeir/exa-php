<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/** Parameters for creating a scheduled Search Monitor. */
readonly class CreateMonitor implements JsonSerializable
{
    /** @param stdClass|null $metadata An object of application-supplied key-value pairs. */
    public function __construct(
        public MonitorSearch $search,
        public Webhook $webhook,
        public ?string $name = null,
        public ?Trigger $trigger = null,
        public ?stdClass $outputSchema = null,
        public ?stdClass $metadata = null,
    ) {}

    /** Convert the monitor configuration to Exa's wire format. */
    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}
