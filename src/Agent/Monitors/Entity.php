<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/** An entity to resolve for an Agent Monitor. */
readonly class Entity implements JsonSerializable
{
    /** @param string $domain Website domain used to identify the entity. */
    public function __construct(
        public string $name,
        public string $domain,
        public ?string $description = null,
    ) {}

    /** Return the entity configuration. */
    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}
