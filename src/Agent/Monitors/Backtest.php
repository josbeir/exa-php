<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/** Status and data for an Agent Monitor backtest. */
readonly class Backtest implements JsonSerializable
{
    /** @param list<stdClass> $data Results from a completed backtest. */
    public function __construct(
        public string $id,
        public string $status,
        public ?string $startTime,
        public ?string $endTime,
        public ?string $expiresAt,
        public ?string $error,
        public array $data,
        private stdClass $raw,
    ) {}

    /** @internal Decode the typed fields and retain the full server representation. */
    public static function fromWire(stdClass $value): self
    {
        return new self(
            Wire::requiredString($value->id ?? null, 'id'),
            Wire::requiredString($value->status ?? null, 'status'),
            Wire::string($value->startTime ?? null),
            Wire::string($value->endTime ?? null),
            Wire::string($value->expiresAt ?? null),
            Wire::string($value->error ?? null),
            Wire::objects($value->data ?? null),
            $value,
        );
    }

    /** Return the full server representation, including additional fields. */
    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}
