<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Status and data for an Agent Monitor backtest.
 */
readonly class Backtest implements JsonSerializable
{
    /**
     * Represent a backtest and any available results.
     *
     * @param string $id Backtest identifier.
     * @param string $status Current state returned by Exa.
     * @param string|null $startTime Start of the historical news window, when returned.
     * @param string|null $endTime End of the historical news window, when returned.
     * @param string|null $expiresAt Time after which Exa may remove the backtest.
     * @param string|null $error Failure message, when available.
     * @param list<stdClass> $data Results from a completed backtest.
     * @param stdClass $raw Original response object retained for serialization.
     */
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

    /**
     * Decode the typed fields and retain the full server representation.
     *
     * @internal
     * @param stdClass $value Decoded server response to map into the SDK value.
     */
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

    /**
     * Return the full server representation, including additional fields.
     */
    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}
