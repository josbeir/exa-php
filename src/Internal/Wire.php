<?php

declare(strict_types=1);

namespace Exa\Internal;

use Exa\Exception\ProtocolException;
use JsonException;
use stdClass;

/** @internal Helpers for JSON objects used by the API. */
final class Wire
{
    /** @param array<array-key, mixed> $values */
    public static function present(array $values): stdClass
    {
        return (object) array_filter($values, static fn(mixed $value): bool => $value !== null);
    }

    public static function decode(string $body): mixed
    {
        return json_decode($body, flags: JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
    }

    /** @throws ProtocolException When the payload is not a JSON object. */
    public static function decodeObject(string $body): stdClass
    {
        try {
            /** @var mixed $value */
            $value = self::decode($body);
        } catch (JsonException $jsonException) {
            throw new ProtocolException('Exa returned invalid JSON.', previous: $jsonException);
        }

        if (!$value instanceof stdClass) {
            throw new ProtocolException('Exa returned a non-object JSON response.');
        }

        return $value;
    }

    public static function string(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    public static function requiredString(mixed $value, string $field): string
    {
        return (
            self::string($value) ?? throw new ProtocolException('Exa response is missing string field ' . $field . '.')
        );
    }

    public static function object(mixed $value): ?stdClass
    {
        return $value instanceof stdClass ? $value : null;
    }

    /** @return list<stdClass> */
    public static function objects(mixed $value): array
    {
        return (
            is_array($value)
                ? array_values(array_filter($value, static fn(mixed $entry): bool => $entry instanceof stdClass))
                : []
        );
    }

    /**
     * @return list<stdClass>
     * @throws ProtocolException When the field is absent or contains a non-object.
     */
    public static function requiredObjects(mixed $value, string $field): array
    {
        if (is_array($value) && array_is_list($value)) {
            $objects = self::objects($value);
            if (count($objects) === count($value)) {
                return $objects;
            }
        }

        throw new ProtocolException('Exa response field ' . $field . ' must be a list of objects.');
    }

    /** @return list<string> */
    public static function strings(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, is_string(...))) : [];
    }
}
