<?php

declare(strict_types=1);

namespace Exa;

use Exa\Internal\Wire;
use stdClass;

/** Confirms deletion of a resource. */
readonly class DeletedResource
{
    public function __construct(
        public string $id,
        public bool $deleted,
        public ?string $object = null,
    ) {}

    /** @internal */
    public static function fromWire(stdClass $value): self
    {
        return new self(
            Wire::requiredString($value->id ?? null, 'id'),
            ($value->deleted ?? false) === true,
            Wire::string($value->object ?? null),
        );
    }
}
