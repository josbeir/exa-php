# Exa PHP SDK

![Packagist: unpublished](https://img.shields.io/badge/Packagist-unpublished-lightgrey?logo=packagist)
[![Mago checked](https://img.shields.io/badge/Mago-checked-2e8540)](https://github.com/josbeir/exa-php/actions/workflows/ci.yml)
[![Codecov](https://codecov.io/gh/josbeir/exa-php/graph/badge.svg?branch=main)](https://app.codecov.io/gh/josbeir/exa-php)
[![Quality gates](https://github.com/josbeir/exa-php/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/josbeir/exa-php/actions/workflows/ci.yml)

Search the web, retrieve page contents, and get answers with citations from PHP 8.4+. This is a community SDK for the [Exa API](https://exa.ai/docs).

## Features

- Search with filters, highlights, and structured output, or extract text and summaries from known URLs. [Search](docs/search.md) · [Contents](docs/contents.md)
- Get answers with citations, stream Search and Answer responses, and follow live Agent events. [Answer](docs/answer.md) · [Streaming](docs/transport.md#stream-and-close-a-response)
- Run research with Exa Agent, schedule recurring searches, and track entity changes with beta Agent Monitors. [Agent](docs/agent.md) · [Monitors](docs/monitors.md)
- Use Exa tools with OpenAI Chat Completions, OpenAI Responses, and Anthropic Messages. [Tool helpers](docs/tools.md)
- Supply a custom PSR-18 HTTP client, configure deadlines and cancellation, and iterate through results one page at a time. [Transport](docs/transport.md)
- Run concurrent requests through a custom async transport adapter in your application's event loop. [Async I/O and streaming](docs/transport.md#stream-and-close-a-response)

## Install

From a checkout, run `composer install`. If your application uses a Composer repository that provides the package, require it by name.

    composer require josbeir/exa-php

## Run a search

Create an API key in the [Exa dashboard](https://dashboard.exa.ai/api-keys). Set it in your application and pass it to the client.

```php
<?php

require 'vendor/autoload.php';

use Exa\Contents\ContentsOptions;
use Exa\Exa;
use Exa\Search\SearchOptions;

$key = getenv('EXA_API_KEY');
if ($key === false || $key === '') {
    throw new RuntimeException('Set EXA_API_KEY before running this example.');
}

$exa = new Exa(apiKey: $key);
$response = $exa->search('Recent developments in fusion energy', new SearchOptions(
    contents: new ContentsOptions(highlights: true),
));

foreach ($response->results as $result) {
    echo $result->url, PHP_EOL;
}
```

See the [SDK documentation](docs/README.md) for all supported workflows and the [official Exa docs](https://exa.ai/docs) for the service reference.
