<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use SensitiveParameter;
use stdClass;

/**
 * A scheduled Search Monitor.
 */
readonly class Monitor implements JsonSerializable
{
    /**
     * Represent a Search Monitor and its current configuration.
     *
     * @param string $id Search Monitor identifier.
     * @param string $status Current state returned by Exa.
     * @param string|null $name Display name, when set.
     * @param stdClass|null $search Saved search configuration.
     * @param stdClass|null $trigger Current run schedule.
     * @param stdClass|null $webhook Webhook destination and event settings.
     * @param string|null $webhookSecret Secret for verifying webhook signatures, when returned.
     * @param string|null $nextRunAt Scheduled time of the next run.
     * @param stdClass $raw Original response object retained for serialization.
     */
    public function __construct(
        public string $id,
        public string $status,
        public ?string $name,
        public ?stdClass $search,
        public ?stdClass $trigger,
        public ?stdClass $webhook,
        #[SensitiveParameter]
        public ?string $webhookSecret,
        public ?string $nextRunAt,
        private stdClass $raw,
    ) {}

    /**
     * Decode the typed fields and retain the full server representation.
     *
     * @internal
     * @param stdClass $value Decoded server response to map into the SDK value.
     */
    public static function fromWire(stdClass $value): self
    {
        return new self(
            Wire::requiredString($value->id ?? null, 'id'),
            Wire::requiredString($value->status ?? null, 'status'),
            Wire::string($value->name ?? null),
            Wire::object($value->search ?? null),
            Wire::object($value->trigger ?? null),
            Wire::object($value->webhook ?? null),
            Wire::string($value->webhookSecret ?? null),
            Wire::string($value->nextRunAt ?? null),
            $value,
        );
    }

    /**
     * Return the full server representation, including additional fields.
     */
    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}
