<?php

declare(strict_types=1);

namespace Exa\Agent\Monitors;

use JsonSerializable;
use stdClass;

/**
 * Configure entities, fields, and the refresh cadence for an Agent Monitor.
 */
readonly class CreateMonitor implements JsonSerializable
{
    /**
     * Choose what the Agent Monitor tracks and how often it refreshes.
     *
     * @param string $cadence Refresh interval, such as 12h or 7d.
     * @param list<Entity> $entities Entities to resolve and research.
     * @param list<Field> $fields Named data fields to extract for each entity.
     */
    public function __construct(
        public string $cadence,
        public array $entities,
        public array $fields,
    ) {}

    /**
     * Return the creation body.
     */
    public function jsonSerialize(): stdClass
    {
        return (object) get_object_vars($this);
    }
}
