<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/** An execution of a Search Monitor. */
readonly class MonitorRun implements JsonSerializable
{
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

    /** @internal Decode the typed fields and retain the full server representation. */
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

    /** Return the full server representation, including additional fields. */
    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}
