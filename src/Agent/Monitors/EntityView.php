<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * An entity and its current fields in an Agent Monitor.
 */
readonly class EntityView implements JsonSerializable
{
    /**
     * Represent a monitored entity and its current field values.
     *
     * @param string|null $id Top-level entity identifier, when returned.
     * @param string|null $name Top-level display name, when returned.
     * @param string|null $domain Top-level website domain, when returned.
     * @param stdClass|null $contents Current field values keyed by field ID.
     * @param stdClass|null $entity Nested entity details, when returned.
     * @param stdClass $raw Original response object retained for serialization.
     */
    public function __construct(
        public ?string $id,
        public ?string $name,
        public ?string $domain,
        public ?stdClass $contents,
        public ?stdClass $entity,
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
            Wire::string($value->name ?? null),
            Wire::string($value->domain ?? null),
            Wire::object($value->contents ?? null),
            Wire::object($value->entity ?? null),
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
