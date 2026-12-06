# Handle errors and warnings

Typed SDK methods check the HTTP status and decode the response. Catch `ExaException` when you need to handle a failed request. Use a specific subclass when the application should react differently to cancellation, timeouts, or malformed responses.

## Read the status and request ID

```php
<?php

use Exa\Exception\CancelledException;
use Exa\Exception\ExaException;
use Exa\Exception\TimeoutException;

try {
    $response = $exa->search('Recent developments in fusion energy');
} catch (CancelledException) {
    return;
} catch (TimeoutException $error) {
    error_log($error->getMessage());
    throw $error;
} catch (ExaException $error) {
    error_log(sprintf(
        'Exa request failed (HTTP %d, code %s, request %s)',
        $error->statusCode,
        $error->errorCode ?? 'unknown',
        $error->requestId ?? 'unknown',
    ));
    throw $error;
}
```

Save the request ID when investigating an API error. The status can be `0` and the request ID can be absent if the failure occurred without an HTTP response. `errorCode` contains Exa's error code or its top-level error tag. `details` contains the decoded error envelope when the SDK can read it.

| Exception | What happened |
| --- | --- |
| `ExaException` | The API returned an unsuccessful status or sent an error in the stream |
| `TransportException` | The HTTP client could not send or receive the request |
| `TimeoutException` | A request or polling deadline elapsed |
| `CancelledException` | The application cancelled local I/O |
| `ProtocolException` | A response or event could not be decoded as expected |
| `RunFailedException` or `RunCancelledException` | `createAndWait()` reached an unsuccessful Agent run state |

Local input validation can raise `InvalidArgumentException` before a request is sent. See the [Exa error code reference](https://exa.ai/docs/admin/error-codes) for server errors, including rate limits and authorization failures.

## Handle responses that contain warnings

An API request can succeed and still return warnings. Read `$response->warnings` on a Search or Contents response and `$chunk->warnings` when streaming. By default, the SDK logs each warning once per client for a given HTTP method, path, warning code, and field.

Set `ClientOptions::$warnings` to route these messages to your application logger. The callback receives the warning object, method, path, and optional request ID. Pass `false` to silence automatic logging and inspect warning data yourself.

## Keep partial results where useful

- [Contents](contents.md#check-for-partial-failures) can return usable pages alongside statuses for URLs it could not fetch.
- [Streaming](streaming.md) can yield chunks before an exception. Close the stream and decide how to display any content already received.
- [Agent](agent.md#retrieve-the-result) can return partial output after it stops. Inspect the returned run for its status and available output.
