<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * A named field that an Agent Monitor keeps up to date.
 */
readonly class Field implements JsonSerializable
{
    /**
     * Describe a value the monitor should keep current.
     *
     * @param string $name Name of the field.
     * @param string $description Natural-language instructions for finding the field’s value.
     * @param string|null $type Optional type for field values. Exa defaults to string.
     */
    public function __construct(
        public string $name,
        public string $description,
        public ?string $type = null,
    ) {}

    /**
     * Return the field configuration.
     */
    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}
