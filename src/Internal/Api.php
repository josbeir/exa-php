<?php

declare(strict_types=1);

namespace Exa\Internal;

use Closure;
use Exa\ClientOptions;
use Exa\Exception\ExaException;
use Exa\Exception\TransportException;
use Exa\Transport\RequestContext;
use Exa\Transport\RequestOptions;
use Exa\Transport\StreamingResponseInterface;
use Exa\Transport\TransportDiscovery;
use InvalidArgumentException;
use JsonException;
use LogicException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use RuntimeException;
use SensitiveParameter;
use stdClass;
use Throwable;

/**
 * Builds requests and interprets the shared HTTP response envelope.
 *
 * @internal
 */
final class Api
{
    private readonly RequestFactoryInterface $requestFactory;

    private readonly StreamFactoryInterface $streamFactory;

    private ?ClientInterface $httpClient;

    private readonly string $baseUrl;

    /**
     * @var array<string, true>
     */
    private array $loggedWarnings = [];

    /**
     * Initialize the shared API transport and authentication.
     *
     * @param string|Closure(RequestContext): string $apiKey Explicit Exa API key or a callable that supplies it for each request.
     * @param ClientOptions $options Factories, HTTP settings, and warning policy configured by the caller.
     */
    public function __construct(
        #[SensitiveParameter]
        private readonly string|Closure $apiKey,
        private readonly ClientOptions $options,
    ) {
        $parts = parse_url($options->baseUrl);
        if (
            !is_array($parts)
            || !array_key_exists('host', $parts)
            || !in_array($parts['scheme'] ?? '', ['https', 'http'], strict: true)
            || array_key_exists('query', $parts)
            || array_key_exists('fragment', $parts)
            || array_key_exists('user', $parts)
        ) {
            throw new InvalidArgumentException(
                'baseUrl must be an absolute HTTP or HTTPS URL without credentials, query, or fragment.',
            );
        }

        if (is_string($apiKey)) {
            $this->validateKey($apiKey);
        }

        new RequestOptions(timeoutMs: $options->timeoutMs);
        $this->baseUrl = rtrim($options->baseUrl, characters: '/');
        $this->requestFactory = $options->requestFactory ?? TransportDiscovery::requestFactory();
        $this->streamFactory = $options->streamFactory ?? TransportDiscovery::streamFactory();
        $this->httpClient = $options->httpClient;
    }

    /**
     * Send a request, check its HTTP status, and decode the JSON object.
     *
     * @param string $method HTTP request method.
     * @param string $path Relative endpoint path on the configured Exa API host.
     * @param stdClass|null $body JSON object to send with the request.
     * @param RequestOptions|null $options Overrides for this API request.
     * @param array<string, scalar|list<scalar>|null> $query Endpoint query parameters before request overrides.
     * @param list<string> $betas Beta feature identifiers to send with this request.
     */
    public function json(
        string $method,
        string $path,
        ?stdClass $body = null,
        ?RequestOptions $options = null,
        array $query = [],
        array $betas = [],
    ): stdClass {
        $response = $this->raw($method, $path, $body, $options, $query, $betas);
        $content = (string) $response->getBody();
        $requestId = $response->getHeaderLine('x-request-id');
        $this->checkStatus($response->getStatusCode(), $content, $requestId);
        $payload =
            $content === '' && $response->getStatusCode() === 204 ? new stdClass() : Wire::decodeObject($content);
        $this->warnings($payload, $method, $path, $requestId);

        return $payload;
    }

    /**
     * Send a request and return a buffered response with its HTTP status.
     *
     * @param string $method HTTP request method.
     * @param string $path Relative endpoint path on the configured Exa API host.
     * @param stdClass|null $body JSON object to send with the request.
     * @param RequestOptions|null $options Overrides for this API request.
     * @param array<string, scalar|list<scalar>|null> $query Endpoint query parameters before request overrides.
     * @param list<string> $betas Beta feature identifiers to send with this request.
     */
    public function raw(
        string $method,
        string $path,
        ?stdClass $body,
        ?RequestOptions $options,
        array $query = [],
        array $betas = [],
    ): ResponseInterface {
        $context = $this->context($options);
        $request = $this->request($context, $method, $path, $body, $options, $query, $betas, ResponseMode::Buffered);
        try {
            $this->httpClient ??= TransportDiscovery::client();
            $context->check();
            $response = $this->httpClient->sendRequest($request);
            $stream = $response->getBody();
            try {
                if ($stream->isSeekable()) {
                    $stream->rewind();
                }

                $buffer = $this->streamFactory->createStream($stream->getContents());
                $context->check();

                return $response->withBody($buffer);
            } catch (RuntimeException $exception) {
                $context->check();
                throw new TransportException('Could not read the Exa response.', previous: $exception);
            } finally {
                $stream->close();
            }
        } catch (ClientExceptionInterface $clientException) {
            $context->check();
            throw new TransportException('Could not send the Exa request.', previous: $clientException);
        }
    }

    /**
     * Open a streaming response and check its startup deadline and HTTP status.
     *
     * @param string $path Relative endpoint path on the configured Exa API host.
     * @param stdClass $body JSON object to send with the request.
     * @param RequestOptions|null $options Overrides for this API request.
     * @param list<string> $betas Beta feature identifiers to send with this request.
     */
    public function open(
        string $path,
        stdClass $body,
        ?RequestOptions $options,
        array $betas,
    ): StreamingResponseInterface {
        $transport = $this->options->streamingTransport ?? throw new LogicException(
            'Set ClientOptions::$streamingTransport to use this Exa streaming method.',
        );
        $context = $this->context($options);
        $request = $this->request($context, 'POST', $path, $body, $options, [], $betas, ResponseMode::EventStream);
        $response = $transport->open($request, $context);
        try {
            $context->check();
            if ($response->statusCode() < 200 || $response->statusCode() >= 300) {
                $this->checkStatus(
                    $response->statusCode(),
                    $this->read($response),
                    $response->headerLine('x-request-id'),
                );
            }

            $context->streamStarted();

            return $response;
        } catch (Throwable $throwable) {
            $response->close();
            throw $throwable;
        }
    }

    /**
     * Collect every byte from a streaming response.
     *
     * @param StreamingResponseInterface $response Open HTTP response providing incremental bytes.
     */
    public function read(StreamingResponseInterface $response): string
    {
        $body = '';
        foreach ($response->chunks() as $chunk) {
            $body .= $chunk;
        }

        return $body;
    }

    /**
     * Report warnings through the configured handler or the default logger.
     *
     * @param stdClass $payload Decoded payload that may contain warnings.
     * @param string $method HTTP request method.
     * @param string $path Relative endpoint path on the configured Exa API host.
     * @param string $requestId Request ID from the response header, if present.
     */
    public function warnings(stdClass $payload, string $method, string $path, string $requestId): void
    {
        $handler = $this->options->warnings;
        if ($handler === false) {
            return;
        }

        foreach (Wire::objects($payload->warnings ?? null) as $warning) {
            $id = Wire::string($payload->requestId ?? null) ?? ($requestId === '' ? null : $requestId);
            if ($handler instanceof Closure) {
                $handler($warning, $method, $path, $id);
                continue;
            }

            $code = Wire::string($warning->code ?? null) ?? 'WARNING';
            $field = Wire::string($warning->path ?? null) ?? '';
            $key = $method . ' ' . $path . ' ' . $code . ' ' . $field;
            if (array_key_exists($key, $this->loggedWarnings)) {
                continue;
            }

            $this->loggedWarnings[$key] = true;
            error_log('[exa] ' . $key . ': ' . (Wire::string($warning->message ?? null) ?? ''));
        }
    }

    /**
     * Combine the call’s cancellation signal with its effective SDK deadline.
     *
     * @param RequestOptions|null $options Overrides for this API request.
     */
    private function context(?RequestOptions $options): RequestContext
    {
        return new RequestContext($options->timeoutMs ?? $this->options->timeoutMs, $options?->cancellation);
    }

    /**
     * Build an authenticated PSR-7 request for Exa.
     *
     * @param RequestContext $context Deadline and cancellation signal for the request.
     * @param string $method HTTP request method.
     * @param string $path Relative endpoint path on the configured Exa API host.
     * @param stdClass|null $body JSON object to send with the request.
     * @param RequestOptions|null $options Overrides for this API request.
     * @param array<string, scalar|list<scalar>|null> $query Endpoint query parameters before request overrides.
     * @param list<string> $betas Beta feature identifiers to send with this request.
     * @param ResponseMode $mode Whether to request a buffered response or an event stream.
     */
    private function request(
        RequestContext $context,
        string $method,
        string $path,
        ?stdClass $body,
        ?RequestOptions $options,
        array $query,
        array $betas,
        ResponseMode $mode,
    ): RequestInterface {
        $context->check();
        if (
            !str_starts_with($path, '/')
            || str_starts_with($path, '//')
            || strpbrk($path, characters: "?#\\\r\n") !== false
        ) {
            throw new InvalidArgumentException('The Exa request path must be relative to the configured API host.');
        }

        $queryString = $this->query($query, $options->query ?? []);

        $method = strtoupper($method);
        $request = $this->requestFactory->createRequest($method, $this->baseUrl . $path . $queryString);

        $headers = $this->headers($context, $options, $betas);
        $stream = $mode === ResponseMode::EventStream;
        if ($stream) {
            $headers['accept'] = 'text/event-stream';
        }
        foreach ($headers as $name => $value) {
            $request = $value === null ? $request->withoutHeader($name) : $request->withHeader($name, $value);
        }

        if (in_array($method, ['POST', 'PUT', 'PATCH'], strict: true)) {
            $payload = (object) [...get_object_vars($body ?? new stdClass()), ...($options->body ?? [])];
            unset($payload->stream);
            if (($body->stream ?? null) === false) {
                $payload->stream = false;
            }
            if ($stream) {
                $payload->stream = true;
            }

            if ($stream || $body instanceof stdClass || (array) $payload !== []) {
                $request = $request->withBody($this->streamFactory->createStream(json_encode(
                    $payload,
                    JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION,
                )));
            }
        }

        return $request;
    }

    /**
     * Merge configured headers with authentication and beta opt-ins.
     *
     * @param RequestContext $context Deadline and cancellation signal for the request.
     * @param RequestOptions|null $options Overrides for this API request.
     * @param list<string> $betas Beta feature identifiers to send with this request.
     * @return array<string, string|null>
     */
    private function headers(RequestContext $context, ?RequestOptions $options, array $betas): array
    {
        $headers = ['user-agent' => 'exa-php', 'content-type' => 'application/json'];
        if ($betas !== []) {
            $headers['exa-beta'] = implode(',', array_unique($betas));
        }

        foreach ($options->headers ?? [] as $name => $value) {
            $headers[strtolower($name)] = $value;
        }

        if (!array_key_exists('x-api-key', $headers) && !array_key_exists('authorization', $headers)) {
            $key = $this->apiKey instanceof Closure ? ($this->apiKey)($context) : $this->apiKey;
            $context->check();
            $this->validateKey($key);
            $headers['authorization'] = 'Bearer ' . $key;
        }

        return $headers;
    }

    /**
     * Apply query overrides and encode the resulting parameters.
     *
     * @param array<string, scalar|list<scalar>|null> $query Endpoint query parameters before request overrides.
     * @param array<string, scalar|list<scalar>|null> $overrides Caller-supplied values that replace or remove endpoint parameters.
     */
    private function query(array $query, array $overrides): string
    {
        $query = [...$query, ...$overrides];
        unset($query['stream']);
        $pairs = [];
        foreach ($query as $name => $values) {
            foreach (is_array($values) ? $values : [$values] as $value) {
                if ($value === null) {
                    continue;
                }

                $encoded = match ($value) {
                    true => 'true',
                    false => 'false',
                    default => (string) $value,
                };
                $pairs[] = rawurlencode($name) . '=' . rawurlencode($encoded);
            }
        }

        return $pairs === [] ? '' : '?' . implode('&', $pairs);
    }

    /**
     * Reject an empty API key or characters unsuitable for an HTTP header.
     *
     * @param string $key API key to include in the authentication header.
     */
    private function validateKey(#[SensitiveParameter] string $key): void
    {
        if (preg_match('/^[!-~]+$/D', $key) !== 1) {
            throw new InvalidArgumentException(
                'The Exa API key must be a non-empty string of visible ASCII characters.',
            );
        }
    }

    /**
     * Raise an API exception for an unsuccessful HTTP response.
     *
     * @param int $status HTTP response status code.
     * @param string $body Response error body, when available.
     * @param string $requestId Exa request identifier, when available.
     */
    private function checkStatus(int $status, string $body, string $requestId): void
    {
        if ($status >= 200 && $status < 300) {
            return;
        }

        try {
            $document = Wire::object(Wire::decode($body));
        } catch (JsonException) {
            $document = null;
        }

        $error = Wire::object($document->error ?? null);
        throw new ExaException(
            Wire::string($error->message ?? $document->message ?? $document->error ?? null)
            ?? (trim($body) === '' ? 'Exa returned HTTP ' . $status . '.' : substr($body, offset: 0, length: 1000)),
            $status,
            Wire::string($document->requestId ?? null) ?? ($requestId === '' ? null : $requestId),
            Wire::string($error->code ?? $document->code ?? null) ?? Wire::string($document->tag ?? null),
            get_object_vars($document ?? new stdClass()),
        );
    }
}
