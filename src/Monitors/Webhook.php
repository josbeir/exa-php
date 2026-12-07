<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Configure the URL and events for a Search Monitor webhook.
 */
readonly class Webhook implements JsonSerializable
{
    /**
     * Choose where Search Monitor events are delivered.
     *
     * @param string $url Destination URL for webhook deliveries.
     * @param list<string>|null $events Event names to receive. Omit for Exa’s default subscriptions.
     */
    public function __construct(
        public string $url,
        public ?array $events = null,
    ) {}

    /**
     * Return the webhook configuration.
     */
    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}
