<?php

declare(strict_types=1);

namespace Exa;

use Closure;
use Exa\Transport\StreamingTransport;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use stdClass;

/** Optional settings for the client and its transport. */
readonly class ClientOptions
{
    /**
     * @param int|null $timeoutMs Default HTTP deadline in milliseconds.
     * @param Closure(stdClass, string, string, ?string): void|false|null $warnings Warning callback, or false to silence logging.
     */
    public function __construct(
        public string $baseUrl = 'https://api.exa.ai',
        public ?int $timeoutMs = null,
        public ?ClientInterface $httpClient = null,
        public ?StreamingTransport $streamingTransport = null,
        public ?RequestFactoryInterface $requestFactory = null,
        public ?StreamFactoryInterface $streamFactory = null,
        public Closure|false|null $warnings = null,
    ) {}
}
