<?php

declare(strict_types=1);

namespace Exa\Agent;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * An Exa Agent run and its current status.
 */
readonly class Run implements JsonSerializable
{
    /**
     * Represent the state of an Agent run, including any result or error.
     *
     * @param string $id Agent run identifier.
     * @param string $status Current state returned by Exa.
     * @param string|null $stopReason Reason the run stopped, when returned.
     * @param string|null $createdAt Creation timestamp, when returned.
     * @param string|null $completedAt Completion timestamp, when returned.
     * @param stdClass|null $output Available output, including text, structured data, or grounding.
     * @param stdClass|null $usage Resource usage reported by Exa.
     * @param stdClass|null $costDollars Cost breakdown in US dollars, when returned.
     * @param stdClass|null $error Failure details, when returned.
     * @param stdClass $raw Original response object retained for serialization.
     */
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

    /**
     * Return the full server representation, including additional fields.
     */
    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}
