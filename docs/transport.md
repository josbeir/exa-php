# Configure HTTP and pagination

Start with `new Exa($key)` to discover an installed PSR-18 client and PSR-17 factories. Use `ClientOptions` to pass instances your application has already configured. [Choose an HTTP client](quickstart.md) · [PHP-HTTP Discovery](https://docs.php-http.org/en/latest/discovery.html)

## Set client defaults

Use `ClientOptions` to set a base URL, a default SDK deadline, or a warning handler.

```php
<?php

use Exa\ClientOptions;
use Exa\Exa;

$exa = new Exa($key, new ClientOptions(timeoutMs: 30_000));
```

The base URL defaults to `https://api.exa.ai`. Supply a key from your application's configuration or pass a callable that returns a key for each request. The callable receives a `RequestContext`, which carries the deadline and cancellation signal.

### Supply a PSR-18 client

Pass your application's `Psr\Http\Client\ClientInterface` as `httpClient`. You can also supply `requestFactory` and `streamFactory`. The SDK discovers each omitted implementation independently.

```php
<?php

use Exa\ClientOptions;
use Exa\Exa;

$exa = new Exa($key, new ClientOptions(httpClient: $httpClient));
```

The PSR-18 client controls redirect policy and in-flight timeouts. Configure both in your application. For SSE, also supply a `streamingTransport`. [Streaming](streaming.md)

### Use CakePHP’s HTTP client

Pass CakePHP’s native PSR-18 client and PSR-17 factories explicitly. [CakePHP HTTP client](https://book.cakephp.org/5.x/core-libraries/httpclient.html)

```php
<?php

use Cake\Http\Client;
use Cake\Http\RequestFactory;
use Cake\Http\StreamFactory;
use Exa\ClientOptions;
use Exa\Exa;

$exa = new Exa($key, new ClientOptions(
    httpClient: new Client(['redirect' => false]),
    requestFactory: new RequestFactory(),
    streamFactory: new StreamFactory(),
));
```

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
| `timeoutMs` | Overrides the SDK deadline for this call |
| `cancellation` | Shares a `Cancellation` signal with the transport |
| `body` | Merges fields into the JSON body for methods that send one |
| `query` | Overrides query parameters. `null` removes a parameter |
| `headers` | Overrides headers case-insensitively. `null` removes a header |

The SDK checks deadlines and cancellation before and after a buffered call. Set your HTTP client's network timeout to bound a call while it waits on I/O. Streaming adapters receive a `RequestContext` with the remaining startup budget and cancellation signal.

The SDK sends the API key as `Authorization: Bearer`. If your proxy requires an `x-api-key` header, pass that header through `RequestOptions`. [Exa authentication](https://exa.ai/docs/reference/search#authorizations)

## Stream and close a response

Use [Streaming](streaming.md) for examples of reading, cancelling, and closing an SSE response.

### Use a custom streaming adapter

Use `PsrStreamingTransport` with a callback that opens a live PSR-7 response, or implement `StreamingTransportInterface` to control how bytes arrive. Pass the adapter as `ClientOptions::$streamingTransport`. `open()` receives a PSR-7 request and a `RequestContext`. It returns a `StreamingResponseInterface` with the status and headers available. Its `chunks()` method yields incremental bytes. Its `close()` method releases the response and supports repeated calls.

Check the context while waiting for I/O and close the connection on failure. To run concurrent requests or streams with AMPHP or Swoole, see [Async I/O](async.md).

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

Where available, `listAll()` yields items and fetches additional pages on demand. `getAll()` collects all items into one array. A malformed page raises `ProtocolException`. Continuing to the next page also requires a usable cursor when `hasMore` is true. Some list endpoints accept filters such as `status` or `since`. [List Agent runs reference](https://exa.ai/docs/reference/agent-api/list-runs)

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
