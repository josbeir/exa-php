<?php

declare(strict_types=1);

namespace Exa\Agent;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/** An event emitted during an Agent run. */
readonly class RunEvent implements JsonSerializable
{
    public function __construct(
        public string $event,
        public ?stdClass $data,
        public ?string $id,
        public ?string $createdAt,
        private stdClass $raw,
    ) {}

    /** @internal Decode the typed fields and retain the full server representation. */
    public static function fromWire(stdClass $value): self
    {
        return new self(
            Wire::requiredString($value->event ?? null, 'event'),
            Wire::object($value->data ?? null),
            Wire::string($value->id ?? null),
            Wire::string($value->createdAt ?? null),
            $value,
        );
    }

    /** Return the full server representation, including additional fields. */
    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}
