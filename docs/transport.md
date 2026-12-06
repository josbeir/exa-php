# Configure HTTP and pagination

The bundled transport opens HTTP connections and reads responses synchronously. Start with `new Exa($key)`. Add client options when you need different deadlines, custom HTTP clients, or request overrides.

## Set client defaults

Use `ClientOptions` to set a base URL, a default timeout, or a warning handler.

```php
<?php

use Exa\ClientOptions;
use Exa\Exa;

$exa = new Exa($key, new ClientOptions(timeoutMs: 30_000));
```

The base URL defaults to `https://api.exa.ai`. Supply a key from your application's configuration or pass a callable that returns a key for each request. The callable receives a `RequestContext`, which carries the deadline and cancellation signal.

### Supply a PSR-18 client

If your application already has a `Psr\Http\Client\ClientInterface`, pass it as `httpClient`. Optional `requestFactory` and `streamFactory` settings let your application supply its own PSR-17 factories.

```php
<?php

use Exa\ClientOptions;
use Exa\Exa;

$exa = new Exa($key, new ClientOptions(httpClient: $httpClient));
```

The PSR-18 client handles buffered requests. It controls its in-flight timeout and cancellation behavior. To stream with this setup, also supply a `streamingTransport`.

## Override one request

Pass `RequestOptions` to set a deadline or add API fields, query parameters, and headers for one call.

```php
<?php

use Exa\Transport\RequestOptions;

$response = $exa->search('Municipal climate adaptation plans', request: new RequestOptions(
    timeoutMs: 10_000,
));
```

| Option | Effect |
| --- | --- |
| `timeoutMs` | Overrides the client timeout for this call |
| `cancellation` | Shares a `Cancellation` signal with the transport |
| `body` | Merges fields into the JSON body for methods that send one |
| `query` | Overrides query parameters. `null` removes a parameter |
| `headers` | Overrides headers case-insensitively. `null` removes a header |

Use typed endpoint options where available. The SDK controls the wire fields required by a streaming method. For the bundled transport, a buffered deadline covers the full response, and a streaming deadline covers startup.

## Stream and close a response

Use [Streaming](streaming.md) for examples of reading, cancelling, and closing an SSE response.

### Use a custom streaming adapter

Implement `Exa\Transport\StreamingTransport` and pass it as `ClientOptions::$streamingTransport`. `open()` receives a PSR-7 request and a `RequestContext`. It returns a `StreamingResponse` with the status and headers available. Its `chunks()` method yields incremental bytes. Its `close()` method releases the response and supports repeated calls.

Check the context while waiting for I/O and close the connection on failure. Your adapter can use AMPHP or Swoole to let other work progress while requests wait for I/O. Use a compatible HTTP client for ordinary requests in that runtime. The SDK's polling helpers wait synchronously.

## Page through a list

Endpoints such as Agent runs and monitors return a `Page` with `data`, `hasMore`, and `nextCursor`. Use one page at a time for interfaces that load more items on demand.

```php
<?php

use Exa\PageOptions;

$runs = $exa->agent->runs;
$page = $runs->list(new PageOptions(limit: 20));

foreach ($page->data as $run) {
    echo $run->id, PHP_EOL;
}

if ($page->hasMore && $page->nextCursor !== null) {
    $next = $runs->list(new PageOptions(cursor: $page->nextCursor, limit: 20));
}
```

Where available, `listAll()` yields items and fetches additional pages on demand. `getAll()` collects all items into one array. Some list endpoints accept filters such as `status` or `since`. Check the matching [Exa API reference](https://exa.ai/docs/reference/search).

## Make a raw request

Use `rawRequest()` to call a relative API path and receive a buffered PSR-7 response. Read the status and decode the body yourself. This method uses the client's authentication and transport settings.

```php
<?php

$response = $exa->rawRequest('/search', body: (object) [
    'query' => 'Recent developments in fusion energy',
]);

if ($response->getStatusCode() === 200) {
    $payload = json_decode((string) $response->getBody(), flags: JSON_THROW_ON_ERROR);
}
```

See [Errors and warnings](errors.md) for the exceptions and metadata returned by typed methods.
