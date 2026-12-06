<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/** An entity and its current fields in an Agent Monitor. */
readonly class EntityView implements JsonSerializable
{
    public function __construct(
        public ?string $id,
        public ?string $name,
        public ?string $domain,
        public ?stdClass $contents,
        public ?stdClass $entity,
        private stdClass $raw,
    ) {}

    /** @internal Decode the typed fields and retain the full server representation. */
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

    /** Return the full server representation, including additional fields. */
    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}
