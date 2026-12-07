<?php

declare(strict_types=1);

namespace Exa;

use Closure;
use Exa\Transport\StreamingTransportInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use stdClass;

/**
 * Optional settings for the client and its transport.
 */
readonly class ClientOptions
{
    /**
     * Configure the HTTP transport and SDK defaults.
     *
     * @param string $baseUrl Base URL for Exa requests. Defaults to the production API.
     * @param int|null $timeoutMs Default SDK deadline in milliseconds. Configure in-flight timeouts in your HTTP client.
     * @param ClientInterface|null $httpClient PSR-18 client for buffered requests. The SDK discovers an installed client when omitted.
     * @param StreamingTransportInterface|null $streamingTransport Adapter for opening a live response when using streaming methods.
     * @param RequestFactoryInterface|null $requestFactory PSR-17 request factory. The SDK discovers an installed factory when omitted.
     * @param StreamFactoryInterface|null $streamFactory PSR-17 stream factory. The SDK discovers an installed factory when omitted.
     * @param Closure(stdClass, string, string, ?string): void|false|null $warnings Warning callback, or false to silence logging.
     */
    public function __construct(
        public string $baseUrl = 'https://api.exa.ai',
        public ?int $timeoutMs = null,
        public ?ClientInterface $httpClient = null,
        public ?StreamingTransportInterface $streamingTransport = null,
        public ?RequestFactoryInterface $requestFactory = null,
        public ?StreamFactoryInterface $streamFactory = null,
        public Closure|false|null $warnings = null,
    ) {}
}
