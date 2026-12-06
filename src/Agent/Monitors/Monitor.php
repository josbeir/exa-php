<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/** An Agent Monitor and its refresh status. */
readonly class Monitor implements JsonSerializable
{
    public function __construct(
        public string $id,
        public string $status,
        public ?string $cadence,
        public ?stdClass $creation,
        public ?stdClass $refresh,
        private stdClass $raw,
    ) {}

    /** @internal Decode the typed fields and retain the full server representation. */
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

    /** Return the full server representation, including additional fields. */
    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}
