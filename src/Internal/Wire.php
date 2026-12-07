<?php

declare(strict_types=1);

namespace Exa\Internal;

use Exa\Exception\ProtocolException;
use JsonException;
use stdClass;

/**
 * Helpers for JSON objects used by the API.
 *
 * @internal
 */
final class Wire
{
    /**
     * Create a JSON object with the supplied non-null fields.
     *
     * @param array<array-key, mixed> $values Fields to keep when their values are non-null.
     */
    public static function present(array $values): stdClass
    {
        return (object) array_filter($values, static fn(mixed $value): bool => $value !== null);
    }

    /**
     * Decode JSON while preserving large integers as strings.
     *
     * @param string $body JSON text to decode.
     */
    public static function decode(string $body): mixed
    {
        return json_decode($body, flags: JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
    }

    /**
     * Decode a response body that must contain a JSON object.
     *
     * @param string $body JSON response body to decode.
     * @throws ProtocolException When the payload is not a JSON object.
     */
    public static function decodeObject(string $body): stdClass
    {
        try {
            /**
             * @var mixed $value
             */
            $value = self::decode($body);
        } catch (JsonException $jsonException) {
            throw new ProtocolException('Exa returned invalid JSON.', previous: $jsonException);
        }

        if (!$value instanceof stdClass) {
            throw new ProtocolException('Exa returned a non-object JSON response.');
        }

        return $value;
    }

    /**
     * Read a string from a decoded JSON value when its type matches.
     *
     * @param mixed $value Decoded JSON value to inspect.
     */
    public static function string(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    /**
     * Require a string field in a decoded response.
     *
     * @param mixed $value Decoded JSON value to inspect.
     * @param string $field Field name to identify in a protocol error.
     */
    public static function requiredString(mixed $value, string $field): string
    {
        return (
            self::string($value) ?? throw new ProtocolException('Exa response is missing string field ' . $field . '.')
        );
    }

    /**
     * Read a JSON object from a decoded value when its type matches.
     *
     * @param mixed $value Decoded JSON value to inspect.
     */
    public static function object(mixed $value): ?stdClass
    {
        return $value instanceof stdClass ? $value : null;
    }

    /**
     * Collect the object entries in a decoded list.
     *
     * @param mixed $value Decoded JSON value to inspect.
     * @return list<stdClass>
     */
    public static function objects(mixed $value): array
    {
        return (
            is_array($value)
                ? array_values(array_filter($value, static fn(mixed $entry): bool => $entry instanceof stdClass))
                : []
        );
    }

    /**
     * Require a list containing only JSON objects.
     *
     * @param mixed $value Decoded JSON value to inspect.
     * @param string $field Field name to identify in a protocol error.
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

    /**
     * Collect the string entries in a decoded list.
     *
     * @param mixed $value Decoded JSON value to inspect.
     * @return list<string>
     */
    public static function strings(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, is_string(...))) : [];
    }
}
