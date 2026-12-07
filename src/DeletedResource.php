<?php

declare(strict_types=1);

namespace Exa;

use Exa\Internal\Wire;
use stdClass;

/**
 * Confirms deletion of a resource.
 */
readonly class DeletedResource
{
    /**
     * Represent Exa’s confirmation that a resource was deleted.
     *
     * @param string $id Identifier of the affected resource.
     * @param bool $deleted Whether Exa confirmed deletion.
     * @param string|null $object Server-supplied resource type, when returned.
     */
    public function __construct(
        public string $id,
        public bool $deleted,
        public ?string $object = null,
    ) {}

    /**
     * Decode the response fields into the SDK value.
     *
     * @internal
     * @param stdClass $value Decoded server response to map into the SDK value.
     */
    public static function fromWire(stdClass $value): self
    {
        return new self(
            Wire::requiredString($value->id ?? null, 'id'),
            ($value->deleted ?? false) === true,
            Wire::string($value->object ?? null),
        );
    }
}
