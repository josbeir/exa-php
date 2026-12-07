<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * An execution of a Search Monitor.
 */
readonly class MonitorRun implements JsonSerializable
{
    /**
     * Represent a Search Monitor run and any available output.
     *
     * @param string $id Monitor run identifier.
     * @param string|null $monitorId ID of the owning Search Monitor, when returned.
     * @param string $status Current state returned by Exa.
     * @param stdClass|null $output Search output and synthesis, when available.
     * @param string|null $failReason Failure reason, when available.
     * @param string|null $createdAt Run creation timestamp.
     * @param string|null $completedAt Run completion timestamp.
     * @param stdClass $raw Original response object retained for serialization.
     */
    public function __construct(
        public string $id,
        public ?string $monitorId,
        public string $status,
        public ?stdClass $output,
        public ?string $failReason,
        public ?string $createdAt,
        public ?string $completedAt,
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
            Wire::string($value->monitorId ?? null),
            Wire::requiredString($value->status ?? null, 'status'),
            Wire::object($value->output ?? null),
            Wire::string($value->failReason ?? null),
            Wire::string($value->createdAt ?? null),
            Wire::string($value->completedAt ?? null),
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
