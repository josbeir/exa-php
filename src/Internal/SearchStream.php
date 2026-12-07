<?php

declare(strict_types=1);

namespace Exa\Internal;

use Exa\Exception\ExaException;
use Exa\Exception\ProtocolException;
use Exa\Search\SearchChunk;
use Exa\Search\SearchResponse;
use Exa\Search\SearchResult;
use Exa\Transport\RequestOptions;
use Exa\Transport\Stream;
use Exa\Transport\StreamingResponseInterface;
use Generator;
use JsonException;
use stdClass;

/**
 * Shared Search and Answer streaming behavior.
 *
 * @internal
 */
final class SearchStream
{
    /**
     * Build the lazy stream for Search or Answer.
     *
     * @param Api $api Shared Exa request transport.
     * @param string $path Relative endpoint path on the configured Exa API host.
     * @param stdClass $body JSON object to send with the request.
     * @param RequestOptions|null $options Overrides for this API request.
     * @param list<string> $betas Beta feature identifiers to send with this request.
     * @return Stream<SearchChunk>
     */
    public static function open(
        Api $api,
        string $path,
        stdClass $body,
        ?RequestOptions $options,
        array $betas = [],
    ): Stream {
        return new Stream(
            static fn(): StreamingResponseInterface => $api->open($path, $body, $options, $betas),
            static fn(StreamingResponseInterface $response): Generator => self::read($api, $path, $response),
        );
    }

    /**
     * Read the response and yield decoded Search or Answer updates.
     *
     * @param Api $api Shared Exa request transport.
     * @param string $path Relative endpoint path on the configured Exa API host.
     * @param StreamingResponseInterface $response Open Search or Answer response.
     * @return Generator<int, SearchChunk>
     */
    private static function read(Api $api, string $path, StreamingResponseInterface $response): Generator
    {
        $id = $response->headerLine('x-request-id');
        $contentType = strtolower($response->headerLine('content-type'));
        if (str_contains($contentType, '/json') || str_contains($contentType, '+json')) {
            $payload = Wire::decodeObject($api->read($response));
            $api->warnings($payload, 'POST', $path, $id);
            $results = $path === '/search'
                ? Wire::requiredObjects($payload->results ?? null, 'results')
                : Wire::objects($payload->results ?? null);
            if ($results !== []) {
                $sources = array_map(SearchResult::fromWire(...), $results);
                yield new SearchChunk(citations: $sources, results: $sources);
            }

            yield from self::chunks($payload);
            return;
        }

        foreach (Sse::frames($response->chunks()) as $frame) {
            if ($frame['data'] === '[DONE]') {
                return;
            }

            try {
                $payload = Wire::object(Wire::decode($frame['data']));
            } catch (JsonException) {
                continue;
            }

            if (!$payload instanceof stdClass) {
                continue;
            }

            self::throwIfError($payload, $id);
            $api->warnings($payload, 'POST', $path, $id);
            yield from self::chunks($payload);
        }

        if ($path === '/search') {
            throw new ProtocolException(
                'The Exa Search stream ended before its completion marker.',
                requestId: $id === '' ? null : $id,
            );
        }
    }

    /**
     * Map one response payload to public streaming chunks.
     *
     * @param stdClass $payload Decoded event or buffered JSON response.
     * @return Generator<int, SearchChunk>
     */
    private static function chunks(stdClass $payload): Generator
    {
        $choices = Wire::objects($payload->choices ?? null);
        $delta = Wire::object($choices[0]->delta ?? null);
        $type = Wire::string($payload->type ?? null);
        $text = Wire::string($payload->delta ?? null) ?? Wire::string($delta->content ?? null);
        $citations = array_map(
            SearchResult::fromWire(...),
            Wire::objects($payload->citations ?? $delta->citations ?? null),
        );
        $warnings = Wire::objects($payload->warnings ?? null);
        $decisions = SearchResponse::normalizeDecisions($payload->decisions ?? null);
        $output = Wire::object($payload->output ?? null);
        /**
         * @var mixed $searchTime
         */
        $searchTime = $payload->searchTime ?? null;
        $notices = Wire::objects($payload->notices ?? null);
        if (
            $type !== null
            || $text !== null && $text !== ''
            || $citations !== []
            || $warnings !== []
            || $decisions instanceof stdClass
            || $output instanceof stdClass
            || $notices !== []
        ) {
            yield new SearchChunk(
                content: $text,
                citations: $citations,
                warnings: $warnings,
                decisions: $decisions,
                type: $type,
                results: $type === 'results'
                    ? array_map(
                        SearchResult::fromWire(...),
                        Wire::requiredObjects($payload->results ?? null, 'results'),
                    )
                    : [],
                grounding: $type === 'grounding' ? Wire::requiredObjects($payload->grounding ?? null, 'grounding') : [],
                output: $output,
                searchTime: is_int($searchTime) || is_float($searchTime) ? $searchTime : null,
                notices: $notices,
            );
        }

        $cost = Wire::object($payload->costDollars ?? null);
        if (is_float($cost->total ?? null) || is_int($cost->total ?? null)) {
            yield new SearchChunk(costDollars: $cost);
        }
    }

    /**
     * Raise an exception for an error reported inside a successful HTTP stream.
     *
     * @param stdClass $payload Decoded event to inspect for an error.
     * @param string $id Fallback request ID from the HTTP response.
     * @throws ExaException For an error reported inside an HTTP success stream.
     */
    private static function throwIfError(stdClass $payload, string $id): void
    {
        $event = match (true) {
            ($payload->type ?? null) === 'error' => $payload,
            ($payload->tag ?? null) === 'ERROR' => Wire::object($payload->payload ?? null),
            default => null,
        };
        if (!$event instanceof stdClass) {
            return;
        }

        $error = Wire::object($event->error ?? null);
        /**
         * @var mixed $code
         */
        $code = $error->code ?? null;
        throw new ExaException(
            Wire::string($error->message ?? null) ?? 'Exa reported a stream error.',
            is_int($code) ? $code : 500,
            Wire::string($event->requestId ?? null) ?? ($id === '' ? null : $id),
            Wire::string($code),
            (array) $event,
        );
    }
}
