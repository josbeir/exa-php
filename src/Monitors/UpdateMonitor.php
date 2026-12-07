<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Omitted;
use JsonSerializable;
use stdClass;

/**
 * Partial update to a Search Monitor. Null clears fields that permit it.
 */
readonly class UpdateMonitor implements JsonSerializable
{
    /**
     * Set the fields to change and leave the other fields omitted.
     *
     * @param string|Omitted|null $name New display name, or null to clear it.
     * @param string|Omitted $status New monitor state to request.
     * @param MonitorSearch|stdClass|Omitted $search An entire search or a partial search object.
     * @param Trigger|Omitted|null $trigger New schedule, or null to clear it.
     * @param stdClass|Omitted|null $outputSchema New synthesis schema, or null to clear it.
     * @param stdClass|Omitted|null $metadata New application metadata, or null to clear it.
     * @param Webhook|Omitted $webhook New delivery configuration.
     */
    public function __construct(
        public string|Omitted|null $name = Omitted::Value,
        public string|Omitted $status = Omitted::Value,
        public MonitorSearch|stdClass|Omitted $search = Omitted::Value,
        public Trigger|Omitted|null $trigger = Omitted::Value,
        public stdClass|Omitted|null $outputSchema = Omitted::Value,
        public stdClass|Omitted|null $metadata = Omitted::Value,
        public Webhook|Omitted $webhook = Omitted::Value,
    ) {}

    /**
     * Return the update body, including explicitly null fields.
     */
    public function jsonSerialize(): stdClass
    {
        return (object) array_filter(
            get_object_vars($this),
            static fn(mixed $field): bool => $field !== Omitted::Value,
        );
    }
}
