<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/public/exa-logo-white.svg" />
    <img src="docs/public/exa-logo-blue.svg" width="208" height="58" alt="Exa logo" />
  </picture>
</p>

<h1 align="center">Exa PHP SDK</h1>

<p align="center">
  <a href="https://packagist.org/packages/josbeir/exa-php-sdk"><img src="https://img.shields.io/packagist/v/josbeir/exa-php-sdk?logo=packagist&amp;label=Packagist" alt="Packagist version" /></a>
  <a href="https://github.com/josbeir/exa-php-sdk/actions/workflows/ci.yml"><img src="https://img.shields.io/badge/Mago-checked-2e8540" alt="Mago checked" /></a>
  <a href="https://app.codecov.io/gh/josbeir/exa-php-sdk"><img src="https://codecov.io/gh/josbeir/exa-php-sdk/graph/badge.svg?branch=main" alt="Codecov" /></a>
  <a href="https://github.com/josbeir/exa-php-sdk/actions/workflows/ci.yml"><img src="https://github.com/josbeir/exa-php-sdk/actions/workflows/ci.yml/badge.svg?branch=main" alt="Quality gates" /></a>
</p>

Search the web, retrieve page contents, and get answers with citations from PHP 8.4+. This community SDK for the Exa API aims for feature parity with Exa’s official JavaScript SDK. [Introduction](https://josbeir.github.io/exa-php-sdk/introduction.html) · [Official JavaScript SDK](https://github.com/exa-labs/exa-js)

## Features

- Search with filters, highlights, and structured output, or extract text and summaries from known URLs. [Search](https://josbeir.github.io/exa-php-sdk/search.html) · [Contents](https://josbeir.github.io/exa-php-sdk/contents.html)
- Get answers with citations, stream Search and Answer responses, and follow live Agent events. [Answer](https://josbeir.github.io/exa-php-sdk/answer.html) · [Streaming](https://josbeir.github.io/exa-php-sdk/streaming.html)
- Run research with Exa Agent, schedule recurring searches, and track entity changes with beta Agent Monitors. [Agent](https://josbeir.github.io/exa-php-sdk/agent.html) · [Monitors](https://josbeir.github.io/exa-php-sdk/monitors.html)
- Use Exa tools with OpenAI Chat Completions, OpenAI Responses, and Anthropic Messages. [Tool helpers](https://josbeir.github.io/exa-php-sdk/tools.html)
- Supply a custom PSR-18 HTTP client, configure deadlines and cancellation, and iterate through results one page at a time. [Transport](https://josbeir.github.io/exa-php-sdk/transport.html)
- Run concurrent requests with AMPHP or Swoole using a runtime-aware HTTP client or streaming adapter. [Async I/O](https://josbeir.github.io/exa-php-sdk/async.html)

## Install

Install the SDK with a PSR-18 HTTP client and PSR-17 factories. Guzzle is one option.

```bash
composer require josbeir/exa-php-sdk guzzlehttp/guzzle
```

The quickstart also shows how to use Symfony HTTP Client or reuse a client your application already has. [Quickstart](https://josbeir.github.io/exa-php-sdk/quickstart.html)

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

Browse the [documentation site](https://josbeir.github.io/exa-php-sdk/). For the service reference, see the [official Exa docs](https://exa.ai/docs).

## Preview the docs

With Node.js 22.12 or later, run these commands from the repository root.

```bash
npm --prefix docs ci
npm --prefix docs run dev
```

Use `npm --prefix docs run build` to build the static site into `docs/.vitepress/dist/`.
