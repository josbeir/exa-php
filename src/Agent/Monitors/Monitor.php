<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * An Agent Monitor and its refresh status.
 */
readonly class Monitor implements JsonSerializable
{
    /**
     * Represent a monitor and the progress of its refresh.
     *
     * @param string $id Agent Monitor identifier.
     * @param string $status Current state returned by Exa.
     * @param string|null $cadence Refresh interval, when returned.
     * @param stdClass|null $creation Progress of the initial setup.
     * @param stdClass|null $refresh Progress of the current refresh.
     * @param stdClass $raw Original response object retained for serialization.
     */
    public function __construct(
        public string $id,
        public string $status,
        public ?string $cadence,
        public ?stdClass $creation,
        public ?stdClass $refresh,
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
            Wire::string($value->cadence ?? null),
            Wire::object($value->creation ?? null),
            Wire::object($value->refresh ?? null),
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
