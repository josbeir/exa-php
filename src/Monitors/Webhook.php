<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/** Configure the URL and events for a Search Monitor webhook. */
readonly class Webhook implements JsonSerializable
{
    /** @param list<string>|null $events */
    public function __construct(
        public string $url,
        public ?array $events = null,
    ) {}

    /** Return the webhook configuration. */
    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}
