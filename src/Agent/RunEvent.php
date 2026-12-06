<?php

declare(strict_types=1);

namespace Exa\Agent;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/** An event emitted during an Agent run. */
readonly class RunEvent implements JsonSerializable
{
    /** @param stdClass|null $data Object payload, with non-object live payloads wrapped under `value`. */
    public function __construct(
        public string $event,
        public ?stdClass $data,
        public ?string $id,
        public ?string $createdAt,
        private stdClass $raw,
        private bool $streamed = false,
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

    /** @internal Map the SSE fields and preserve the original decoded payload. */
    public static function fromStream(string $event, ?string $id, mixed $payload): self
    {
        return new self(
            $event,
            Wire::object($payload) ?? (object) ['value' => $payload],
            $id,
            null,
            (object) ['event' => $event, 'id' => $id, 'data' => $payload],
            streamed: true,
        );
    }

    /** Return the original event payload as a decoded JSON value or, for a plain-text SSE event, a string. */
    public function payload(): mixed
    {
        return $this->raw->data ?? null;
    }

    /** Return the event envelope, with non-object live payloads wrapped under `data.value`. */
    public function jsonSerialize(): stdClass
    {
        $event = clone $this->raw;
        if ($this->streamed) {
            $event->data = $this->data;
        }

        return $event;
    }
}
