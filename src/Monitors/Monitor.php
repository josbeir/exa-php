<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use SensitiveParameter;
use stdClass;

/** A scheduled Search Monitor. */
readonly class Monitor implements JsonSerializable
{
    public function __construct(
        public string $id,
        public string $status,
        public ?string $name,
        public ?stdClass $search,
        public ?stdClass $trigger,
        public ?stdClass $webhook,
        #[SensitiveParameter]
        public ?string $webhookSecret,
        public ?string $nextRunAt,
        private stdClass $raw,
    ) {}

    /** @internal Decode the typed fields and retain the full server representation. */
    public static function fromWire(stdClass $value): self
    {
        return new self(
            Wire::requiredString($value->id ?? null, 'id'),
            Wire::requiredString($value->status ?? null, 'status'),
            Wire::string($value->name ?? null),
            Wire::object($value->search ?? null),
            Wire::object($value->trigger ?? null),
            Wire::object($value->webhook ?? null),
            Wire::string($value->webhookSecret ?? null),
            Wire::string($value->nextRunAt ?? null),
            $value,
        );
    }

    /** Return the full server representation, including additional fields. */
    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}
