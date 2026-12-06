<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/** An item in an Agent Monitor change feed. */
readonly class Change implements JsonSerializable
{
    public function __construct(
        public ?string $id,
        public ?string $entityId,
        public ?string $field,
        public ?int $version,
        private stdClass $raw,
    ) {}

    /** @internal Decode the typed fields and retain the full server representation. */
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

    /** Return the full server representation, including additional fields. */
    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}
