# Run requests concurrently

The default Exa PHP transport runs synchronously. In an async application, supply an HTTP client or streaming adapter that can yield control to your runtime while it waits on network I/O. Calls such as `search()` still return a `SearchResponse` to the calling task.

| What you want to run concurrently | Configure |
| --- | --- |
| Buffered requests such as `search()`, `getContents()`, and `answer()` | A runtime-aware PSR-18 client in `ClientOptions::$httpClient` |
| Server-sent events from Search, Answer, or Agent | A runtime-aware `StreamingTransport` in `ClientOptions::$streamingTransport` |

A generator lets you read one chunk or item at a time. Concurrency comes from the runtime and the I/O it can suspend. [Streaming](streaming.md)

## AMPHP

AMPHP uses PHP Fibers and the Revolt event loop. Install its PSR-18 adapter in your application alongside Exa PHP. [AMPHP concurrency](https://amphp.org/amp) · [AMPHP PSR-18 adapter](https://github.com/amphp/http-client-psr7)

```bash
composer require amphp/http-client-psr7
```

Pass your API key as `$key`, as in the [quickstart](quickstart.md). Schedule both searches with `async()` and await their results together.

```php
<?php

use Amp\Http\Client\HttpClientBuilder;
use Amp\Http\Client\Psr7\PsrAdapter;
use Amp\Http\Client\Psr7\PsrHttpClient;
use Exa\ClientOptions;
use Exa\Exa;
use Exa\Search\SearchResponse;
use Nyholm\Psr7\Factory\Psr17Factory;

use function Amp\async;
use function Amp\Future\await;

$factory = new Psr17Factory();
$http = new PsrHttpClient(HttpClientBuilder::buildDefault(), new PsrAdapter($factory, $factory));
$exa = new Exa($key, new ClientOptions(httpClient: $http));

$responses = await([
    'solar' => async(static fn(): SearchResponse => $exa->search('Municipal solar programs in Belgium')),
    'heat' => async(static fn(): SearchResponse => $exa->search('Heat pump incentives in Belgium')),
]);

foreach ($responses as $topic => $response) {
    printf("%s: %d results\n", $topic, count($response->results));
}
```

## Swoole and OpenSwoole

Swoole can run HTTP requests inside extension-backed coroutines. This CLI example uses Guzzle’s cURL handler as the PSR-18 client. It requires a Swoole build with native cURL hook support, and enables the hook before starting the coroutines. [Swoole coroutines and hooks](https://github.com/swoole/swoole-src) · [Guzzle handlers](https://docs.guzzlephp.org/en/stable/handlers-and-middleware.html)

```bash
composer require guzzlehttp/guzzle
```

```php
<?php

use Exa\ClientOptions;
use Exa\Exa;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\HandlerStack;
use Swoole\Coroutine;
use Swoole\Runtime;

use function Swoole\Coroutine\run;

Runtime::enableCoroutine(SWOOLE_HOOK_NATIVE_CURL);
$http = new Client(['handler' => HandlerStack::create(new CurlHandler())]);
$exa = new Exa($key, new ClientOptions(httpClient: $http));

run(static function () use ($exa): void {
    foreach (['Municipal solar programs in Belgium', 'Heat pump incentives in Belgium'] as $query) {
        Coroutine::create(static function () use ($exa, $query): void {
            $response = $exa->search($query);
            printf("%s: %d results\n", $query, count($response->results));
        });
    }
});
```

In a Swoole server, use the coroutine context supplied by your application. For OpenSwoole, configure its native cURL hook and use its coroutine APIs. [OpenSwoole native cURL hook](https://openswoole.com/docs/runtime-hooks/swoole-hook-native-curl)

## Stream with an async adapter

The PSR-18 examples above buffer each response. For SSE, supply a `StreamingTransport` that opens the response and yields bytes using your runtime's nonblocking I/O. Configure it alongside your HTTP client.

```php
<?php

use Exa\ClientOptions;
use Exa\Exa;

$exa = new Exa($key, new ClientOptions(
    httpClient: $http,
    streamingTransport: $streamingAdapter,
));
```

Use `RequestContext::remainingSeconds()` to set the startup timeout in your runtime. Check for cancellation during I/O and bound read waits so the adapter can respond even when the server sends no bytes. Close the stream in `finally` when consuming it. [Streaming adapter contract](transport.md#use-a-custom-streaming-adapter) · [Stream cleanup](streaming.md)

For Agent jobs, schedule `runs->get()` with your runtime’s timers if you need nonblocking polling. The SDK’s built-in polling helpers wait between checks using PHP’s sleep functions. [Retrieve an Agent result](agent.md#retrieve-the-result)
