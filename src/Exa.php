<?php

declare(strict_types=1);

namespace Exa;

use Closure;
use Exa\Agent\AgentClient;
use Exa\Answer\AnswerOptions;
use Exa\Answer\AnswerResponse;
use Exa\Contents\ContentsOptions;
use Exa\Internal\Api;
use Exa\Internal\Poller;
use Exa\Internal\SearchStream;
use Exa\Monitors\MonitorsClient;
use Exa\Search\SearchChunk;
use Exa\Search\SearchOptions;
use Exa\Search\SearchResponse;
use Exa\Search\SearchResult;
use Exa\Search\SearchType;
use Exa\Tools\Anthropic\AnthropicTools;
use Exa\Tools\OpenAI\OpenAITools;
use Exa\Tools\Tools;
use Exa\Transport\RequestContext;
use Exa\Transport\RequestOptions;
use Exa\Transport\Stream;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use SensitiveParameter;
use stdClass;

/**
 * Search the web, retrieve contents, and manage Exa workflows.
 */
class Exa
{
    public const string DYNAMIC_HIGHLIGHTS_BETA = 'dynamic-highlights-2026-08-28';

    /**
     * Access Agent runs and Agent Monitors.
     */
    public readonly AgentClient $agent;

    /**
     * Access scheduled Search Monitors and their runs.
     */
    public readonly MonitorsClient $monitors;

    /**
     * Build provider-neutral tools that execute Search or Contents calls.
     */
    public readonly Tools $tools;

    /**
     * Build and handle tools for OpenAI Chat Completions and Responses.
     */
    public readonly OpenAITools $openai;

    /**
     * Build and handle tools for Anthropic Messages.
     */
    public readonly AnthropicTools $anthropic;

    private readonly Api $api;

    /**
     * Create an authenticated client for Exa.
     *
     * @param string|callable(RequestContext): string $apiKey An explicit API key or a per-request provider.
     * @param ClientOptions|null $options HTTP transport, API base URL, and request defaults.
     */
    public function __construct(#[SensitiveParameter] string|callable $apiKey, ?ClientOptions $options = null)
    {
        $options ??= new ClientOptions();
        $keyProvider = is_string($apiKey) ? $apiKey : Closure::fromCallable($apiKey);
        $this->api = new Api($keyProvider, $options);
        $this->agent = new AgentClient($this->api, new Poller(defaultTimeoutMs: $options->timeoutMs));
        $this->monitors = new MonitorsClient($this->api);
        $this->tools = new Tools($this);
        $this->openai = new OpenAITools($this->tools);
        $this->anthropic = new AnthropicTools($this->tools);
    }

    /**
     * Find relevant pages and optionally extract content in the same request.
     *
     * @param string $query Natural-language description of the pages to find.
     * @param SearchOptions|null $options Search, contents, and synthesis options.
     * @param RequestOptions|null $request Overrides for this API request.
     */
    public function search(
        string $query,
        ?SearchOptions $options = null,
        ?RequestOptions $request = null,
    ): SearchResponse {
        return SearchResponse::fromWire($this->api->json(
            'POST',
            '/search',
            $this->searchBody($query, $options),
            $request,
            betas: $options->betas ?? [],
        ));
    }

    /**
     * Stream Search results and synthesis updates as they arrive.
     *
     * @param string $query Natural-language description of the pages to find.
     * @param SearchOptions|null $options Search settings. Supply an output schema to request streamed synthesis.
     * @param RequestOptions|null $request Overrides for this API request.
     * @return Stream<SearchChunk> Single-use stream that opens when iteration begins.
     * @throws InvalidArgumentException If the selected search type is lite.
     */
    public function streamSearch(string $query, ?SearchOptions $options = null, ?RequestOptions $request = null): Stream
    {
        if (in_array($options?->type, [SearchType::Lite, 'lite'], strict: true)) {
            throw new InvalidArgumentException('The lite search type does not support streaming.');
        }

        return SearchStream::open(
            $this->api,
            '/search',
            $this->searchBody($query, $options),
            $request,
            $options->betas ?? [],
        );
    }

    /**
     * Extract page contents when you already have URLs.
     *
     * @param string|list<string>|list<SearchResult> $urls The URLs or previous search results.
     * @param ContentsOptions|null $options Content fields and crawling options.
     * @param RequestOptions|null $request Overrides for this API request.
     * @param string|null $userIdentifier Optional opaque identifier for the end user.
     * @param list<string> $betas Exa beta tokens.
     * @throws InvalidArgumentException If the supplied URL list is empty or contains an empty URL.
     */
    public function getContents(
        string|array $urls,
        ?ContentsOptions $options = null,
        ?RequestOptions $request = null,
        ?string $userIdentifier = null,
        array $betas = [],
    ): SearchResponse {
        $urls = is_string($urls) ? [$urls] : $urls;
        if ($urls === [] || in_array('', $urls, strict: true)) {
            throw new InvalidArgumentException('Provide at least one non-empty URL.');
        }

        $body = $options?->jsonSerialize() ?? new stdClass();
        $body->urls = array_map(static fn(string|SearchResult $url): string => $url instanceof SearchResult
            ? $url->url
            : $url, $urls);
        if ($userIdentifier !== null) {
            $body->userIdentifier = $userIdentifier;
        }

        return SearchResponse::fromContentsWire($this->api->json('POST', '/contents', $body, $request, betas: $betas));
    }

    /**
     * Answer a query with supporting web citations.
     *
     * @param string $query Question for Exa to answer using web sources.
     * @param AnswerOptions|null $options Answer model, content, and output settings.
     * @param RequestOptions|null $request Overrides for this API request.
     */
    public function answer(
        string $query,
        ?AnswerOptions $options = null,
        ?RequestOptions $request = null,
    ): AnswerResponse {
        $body = $this->answerBody($query, $options);
        $body->stream = false;

        return AnswerResponse::fromWire($this->api->json('POST', '/answer', $body, $request));
    }

    /**
     * Stream answer text, citations, and cost as they arrive.
     *
     * @param string $query Question for Exa to answer using web sources.
     * @param AnswerOptions|null $options Answer model, content, and output settings.
     * @param RequestOptions|null $request Overrides for this API request.
     * @return Stream<SearchChunk> Single-use stream that opens when iteration begins.
     */
    public function streamAnswer(string $query, ?AnswerOptions $options = null, ?RequestOptions $request = null): Stream
    {
        return SearchStream::open($this->api, '/answer', $this->answerBody($query, $options), $request);
    }

    /**
     * Send an authenticated request to an Exa path and return the buffered PSR-7 response.
     *
     * Inspect the response status and decode the body in the calling application.
     *
     * @param string $path Relative endpoint path on the configured Exa API host.
     * @param string $method HTTP method. Defaults to POST.
     * @param stdClass|null $body JSON request object for POST, PUT, or PATCH.
     * @param RequestOptions|null $options Overrides for this API request.
     * @throws InvalidArgumentException If the endpoint path is outside the configured API host.
     */
    public function rawRequest(
        string $path,
        string $method = 'POST',
        ?stdClass $body = null,
        ?RequestOptions $options = null,
    ): ResponseInterface {
        return $this->api->raw($method, $path, $body, $options);
    }

    /**
     * Build the JSON body for Search and apply the SDK’s content defaults.
     *
     * @param string $query Search query to include in the request.
     * @param SearchOptions|null $options Search and content settings.
     */
    private function searchBody(string $query, ?SearchOptions $options): stdClass
    {
        $body = $options?->jsonSerialize() ?? new stdClass();
        $body->query = $query;
        if ($options?->contents === false) {
            unset($body->contents);

            return $body;
        }
        if (!$options?->contents instanceof ContentsOptions) {
            $body->contents = (object) ['text' => (object) ['maxCharacters' => 10_000]];
        }

        return $body;
    }

    /**
     * Build the JSON body for Answer.
     *
     * @param string $query Question to include in the request.
     * @param AnswerOptions|null $options Answer model and generation settings.
     */
    private function answerBody(string $query, ?AnswerOptions $options): stdClass
    {
        $body = ($options ?? new AnswerOptions())->jsonSerialize();
        $body->query = $query;

        return $body;
    }
}
