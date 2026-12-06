# Configure the HTTP transport

Pass a `ClientOptions` object when you need a custom base URL, deadline, warning handler, or HTTP client. The bundled adapter uses Symfony HttpClient. You can pass any PSR-18 client for ordinary requests.

```php
<?php

use Exa\ClientOptions;
use Exa\Exa;

$exa = new Exa(apiKey: $key, options: new ClientOptions(
    baseUrl: 'https://api.eu.exa.ai',
    timeoutMs: 30_000,
    httpClient: $httpClient,
));
```

The calling application supplies the API key and optional base URL. The base URL defaults to `https://api.exa.ai`. A callable API key provider runs for each request and receives the request context.

## Stream and close a response

Calling a streaming method creates a lazy, single-use iterable. Iteration opens the request. Close the stream when you stop reading early. The [Answer example](examples/stream-answer.php) uses `finally` so it closes on errors as well.

When using a custom PSR-18 client, supply a `StreamingTransport` for SSE. Its response must provide incremental bytes and support close. An adapter for AMPHP or Swoole can use the application's runtime. The bundled client and polling helpers run synchronously.

## Set request options

Use `RequestOptions` to add body fields, headers, and query parameters or override a request’s timeout. The method controls whether a request streams. For the bundled transport, a buffered request timeout covers the full response and a successful stream timeout covers startup. Pass a `Cancellation` signal to end a stream that is already open. Custom PSR-18 clients control their own in-flight deadlines and cancellation.

## Page through results and handle errors

Call `list()` for one page and pass `nextCursor` to continue. Call `listAll()` to fetch pages as needed or `getAll()` to collect them.

Catch `ExaException` to read the HTTP status, server error code, and request ID. `TimeoutException`, `CancelledException`, and `ProtocolException` identify specific failures. During streaming, an error can arrive after earlier chunks have been yielded. See Exa’s [error codes](https://exa.ai/docs/admin/error-codes) and [SDK request options](https://github.com/exa-labs/exa-js/tree/v2.30.0#request-options).
