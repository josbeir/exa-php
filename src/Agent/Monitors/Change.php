<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * An item in an Agent Monitor change feed.
 */
readonly class Change implements JsonSerializable
{
    /**
     * Represent a change to an Agent Monitor field.
     *
     * @param string|null $id Change identifier, when returned.
     * @param string|null $entityId ID of the entity that changed.
     * @param string|null $field Field affected by the change.
     * @param int|null $version Monitor version associated with this change.
     * @param stdClass $raw Original response object retained for serialization.
     */
    public function __construct(
        public ?string $id,
        public ?string $entityId,
        public ?string $field,
        public ?int $version,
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
            Wire::string($value->id ?? null),
            Wire::string($value->entityId ?? null),
            Wire::string($value->field ?? null),
            is_int($value->version ?? null) ? $value->version : null,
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
