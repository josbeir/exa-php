<?php

declare(strict_types=1);

namespace Exa\Agent;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/** An Exa Agent run and its current status. */
readonly class Run implements JsonSerializable
{
    public function __construct(
        public string $id,
        public string $status,
        public ?string $stopReason,
        public ?string $createdAt,
        public ?string $completedAt,
        public ?stdClass $output,
        public ?stdClass $usage,
        public ?stdClass $costDollars,
        public ?stdClass $error,
        private stdClass $raw,
    ) {}

    /** @internal Decode the typed fields and retain the full server representation. */
    public static function fromWire(stdClass $value): self
    {
        return new self(
            Wire::requiredString($value->id ?? null, 'id'),
            Wire::requiredString($value->status ?? null, 'status'),
            Wire::string($value->stopReason ?? null),
            Wire::string($value->createdAt ?? null),
            Wire::string($value->completedAt ?? null),
            Wire::object($value->output ?? null),
            Wire::object($value->usage ?? null),
            Wire::object($value->costDollars ?? null),
            Wire::object($value->error ?? null),
            $value,
        );
    }

    /** Return the full server representation, including additional fields. */
    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}
