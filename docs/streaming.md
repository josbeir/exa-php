# Stream results as they arrive

Use streaming to display partial text or Agent progress as Exa sends it. Streaming methods return a lazy, single-use `Stream`. The HTTP request opens when you start iterating.

## Configure a streaming transport

Use `PsrStreamingTransport` with a callback that returns a live PSR-7 response. The callback configures streaming and network timeouts in the HTTP client. Use a custom `StreamingTransport` when you need your runtime to interrupt idle network reads. [Transport contract](transport.md#use-a-custom-streaming-adapter)

::: code-group

```php [Guzzle]
<?php

use Exa\ClientOptions;
use Exa\Exa;
use Exa\Transport\PsrStreamingTransport;
use Exa\Transport\RequestContext;
use GuzzleHttp\Client;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

$http = new Client();
$transport = new PsrStreamingTransport(static fn(
    RequestInterface $request,
    RequestContext $context,
): ResponseInterface => $http->send($request, [
    'stream' => true,
    'allow_redirects' => false,
    'http_errors' => false,
    'timeout' => $context->remainingSeconds() ?? 0,
]));
$exa = new Exa($key, new ClientOptions(httpClient: $http, streamingTransport: $transport));
```

```php [Symfony HTTP Client]
<?php

use Exa\ClientOptions;
use Exa\Exa;
use Exa\Transport\PsrStreamingTransport;
use Exa\Transport\RequestContext;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpClient\Psr18Client;

$http = new Psr18Client()->withOptions(['max_redirects' => 0]);
$transport = new PsrStreamingTransport(static fn(
    RequestInterface $request,
    RequestContext $context,
): ResponseInterface => $http->withOptions([
    'buffer' => false,
    'timeout' => $context->remainingSeconds() ?? -1,
])->sendRequest($request));
$exa = new Exa($key, new ClientOptions(httpClient: $http, streamingTransport: $transport));
```

:::

Guzzle’s default streaming handler uses PHP stream wrappers, which require `allow_url_fopen`. The Symfony example uses an inactivity timeout. A pause of that duration during streaming can also end the request. [Guzzle stream option](https://docs.guzzlephp.org/en/stable/request-options.html#stream) · [Symfony timeouts](https://symfony.com/doc/current/http_client.html#dealing-with-network-timeouts)

## Choose a streaming method

| To receive | Call | Yields |
| --- | --- | --- |
| A generated answer and citations | `$exa->streamAnswer($question)` | `SearchChunk` |
| Search synthesis and metadata | `$exa->streamSearch($query, $options)` | `SearchChunk` |
| Live events for a new Agent run | `$exa->agent->runs->createStream($task)` | `RunEvent` |

## Print answer text and collect citations

A chunk can carry text, citations, or metadata. Text chunks contain fragments, so append them in order. Collect citations across all chunks.

```php
<?php

$stream = $exa->streamAnswer('What is a heat pump?');
$sources = [];

try {
    foreach ($stream as $chunk) {
        echo $chunk->content ?? '';
        foreach ($chunk->citations as $source) {
            $sources[$source->url] = $source;
        }
    }
} finally {
    $stream->close();
}

echo PHP_EOL;
foreach ($sources as $source) {
    echo $source->url, PHP_EOL;
}
```

For Search, use `streamSearch()` with an `outputSchema`. Exa uses SSE when the search requests synthesized output. For text synthesis, set `outputSchema: (object) ['type' => 'text']` in `SearchOptions`. Inspect `warnings`, `decisions`, or `costDollars` on the chunks when you need that metadata. See the [Search API reference](https://exa.ai/docs/reference/search).

> [!TIP]
> Use `finally` to close the stream after an early break or an exception. When a stream fails after yielding data, your application can keep the partial output and report how it ended.

## Cancel a stream

Pass `Cancellation` in `RequestOptions` to share the cancellation signal with code that renders or manages the response. Call `cancel()` when that code decides to stop. `PsrStreamingTransport` checks the signal between reads and raises `CancelledException`. Keep `close()` in `finally`.

```php
<?php

use Exa\Transport\Cancellation;
use Exa\Transport\RequestOptions;

$cancellation = new Cancellation();
$stream = $exa->streamAnswer(
    'What is a heat pump?',
    request: new RequestOptions(timeoutMs: 10_000, cancellation: $cancellation),
);
```

The SDK checks the deadline while opening the stream. Your adapter controls how long a network read can block. To run streams concurrently, see [Stream with an async adapter](async.md#stream-with-an-async-adapter).

## Stream Agent events

Create a run and iterate over its `RunEvent` objects. Read `event` for the event type and `data` for the event payload.

```php
<?php

use Exa\Agent\CreateRun;

$stream = $exa->agent->runs->createStream(new CreateRun(
    query: 'Compare the research designs in recent studies on urban cooling.',
));

try {
    foreach ($stream as $event) {
        echo $event->event, PHP_EOL;
    }
} finally {
    $stream->close();
}
```

When you have a run ID and need its recorded events, use `$exa->agent->runs->events->list($runId)`. See the [List run events reference](https://exa.ai/docs/reference/agent-api/list-run-events) for available event types.
