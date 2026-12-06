<?php

declare(strict_types=1);

namespace Exa\Internal;

use Exa\Exception\ExaException;
use Exa\Search\SearchChunk;
use Exa\Search\SearchResponse;
use Exa\Search\SearchResult;
use Exa\Transport\RequestOptions;
use Exa\Transport\Stream;
use Exa\Transport\StreamingResponse;
use Generator;
use JsonException;
use stdClass;

/** @internal Shared Search and Answer streaming behavior. */
final class SearchStream
{
    /**
     * @param list<string> $betas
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
            static fn(): StreamingResponse => $api->open($path, $body, $options, $betas),
            static fn(StreamingResponse $response): Generator => self::read($api, $path, $response),
        );
    }

    /** @return Generator<int, SearchChunk> */
    private static function read(Api $api, string $path, StreamingResponse $response): Generator
    {
        $id = $response->headerLine('x-request-id');
        $contentType = strtolower($response->headerLine('content-type'));
        if (str_contains($contentType, '/json') || str_contains($contentType, '+json')) {
            $payload = Wire::decodeObject($api->read($response));
            $api->warnings($payload, 'POST', $path, $id);
            $results = Wire::objects($payload->results ?? null);
            if ($results !== []) {
                yield new SearchChunk(citations: array_map(SearchResult::fromWire(...), $results));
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
    }

    /** @return Generator<int, SearchChunk> */
    private static function chunks(stdClass $payload): Generator
    {
        $choices = Wire::objects($payload->choices ?? null);
        $delta = Wire::object($choices[0]->delta ?? null);
        $text = Wire::string($delta->content ?? null);
        $citations = array_map(SearchResult::fromWire(...), Wire::objects($payload->citations ?? null));
        $warnings = Wire::objects($payload->warnings ?? null);
        $decisions = SearchResponse::normalizeDecisions($payload->decisions ?? null);
        if ($text !== null && $text !== '' || $citations !== [] || $warnings !== [] || $decisions instanceof stdClass) {
            yield new SearchChunk($text, $citations, $warnings, $decisions);
        }

        $cost = Wire::object($payload->costDollars ?? null);
        if (is_float($cost->total ?? null) || is_int($cost->total ?? null)) {
            yield new SearchChunk(costDollars: $cost);
        }
    }

    /** @throws ExaException For an error reported inside an HTTP success stream. */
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
        /** @var mixed $code */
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
