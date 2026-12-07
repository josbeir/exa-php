<?php

declare(strict_types=1);

namespace Exa\Agent;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * An event emitted during an Agent run.
 */
readonly class RunEvent implements JsonSerializable
{
    /**
     * Represent an event from an Agent run.
     *
     * @param string $event Event type sent by Exa.
     * @param stdClass|null $data Object payload, with non-object live payloads wrapped under `value`.
     * @param string|null $id Event identifier, when available.
     * @param string|null $createdAt Timestamp on a stored event.
     * @param stdClass $raw Original response object retained for serialization.
     * @param bool $streamed Whether the event came from a live stream.
     */
    public function __construct(
        public string $event,
        public ?stdClass $data,
        public ?string $id,
        public ?string $createdAt,
        private stdClass $raw,
        private bool $streamed = false,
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
            Wire::requiredString($value->event ?? null, 'event'),
            Wire::object($value->data ?? null),
            Wire::string($value->id ?? null),
            Wire::string($value->createdAt ?? null),
            $value,
        );
    }

    /**
     * Map the SSE fields and preserve the original decoded payload.
     *
     * @internal
     * @param string $event SSE event name.
     * @param string|null $id ID field from the SSE frame, when present.
     * @param mixed $payload Decoded JSON payload or plain event text.
     */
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

    /**
     * Return the original event payload as a decoded JSON value or, for a plain-text SSE event, a string.
     */
    public function payload(): mixed
    {
        return $this->raw->data ?? null;
    }

    /**
     * Return the event envelope, with non-object live payloads wrapped under `data.value`.
     */
    public function jsonSerialize(): stdClass
    {
        $event = clone $this->raw;
        if ($this->streamed) {
            $event->data = $this->data;
        }

        return $event;
    }
}
