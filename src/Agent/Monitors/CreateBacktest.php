<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use JsonSerializable;
use stdClass;

/** Run Agent Monitor field extraction over a past news window. */
readonly class CreateBacktest implements JsonSerializable
{
    /**
     * @param list<Entity> $entities
     * @param list<Field> $fields
     * @param string $startTime ISO 8601 start of the news window.
     * @param string $endTime ISO 8601 end of the news window.
     */
    public function __construct(
        public array $entities,
        public array $fields,
        public string $startTime,
        public string $endTime,
    ) {}

    /** Return the backtest creation body. */
    public function jsonSerialize(): stdClass
    {
        return (object) get_object_vars($this);
    }
}
