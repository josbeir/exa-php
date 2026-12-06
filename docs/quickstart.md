# Run your first search

Install Exa PHP, pass in an API key, and print the links and excerpts from a search.

## 1. Install the package

You need PHP 8.4 or later and Composer. Once the first release is available on Packagist, run this from your project directory.

```bash
composer require josbeir/exa-php-sdk
```

## 2. Add an API key

Create a key in the Exa dashboard. Give it to your application through its configuration or secret manager. This example uses a shell environment variable. [Exa dashboard](https://dashboard.exa.ai/api-keys)

```bash
export EXA_API_KEY="your_api_key_here"
```

## 3. Search with highlights

Save this as `search.php` next to `composer.json`. The script reads the key from the environment and passes it to the `Exa` constructor.

```php
<?php

use Exa\Contents\ContentsOptions;
use Exa\Exa;
use Exa\Search\SearchOptions;

require __DIR__ . '/vendor/autoload.php';

$key = getenv('EXA_API_KEY');
if ($key === false || $key === '') {
    throw new RuntimeException('Set EXA_API_KEY first.');
}

$exa = new Exa($key);
$response = $exa->search(
    'Recent developments in fusion energy',
    new SearchOptions(contents: new ContentsOptions(highlights: true)),
);

foreach ($response->results as $source) {
    echo $source->url, PHP_EOL;
    foreach ($source->highlights as $highlight) {
        echo $highlight, PHP_EOL;
    }
}
```

Run the script.

```bash
php search.php
```

Each result has a URL and may include a title and publication date. Highlights are short excerpts relevant to your query. A result can have an empty highlights list.

> [!TIP]
> If the request fails, check that your API key is available in the same shell that runs PHP. An `ExaException` can include the HTTP status, error code, and request ID. [Errors and warnings](errors.md)

## Next steps

- [Tune a search](search.md) when you need full text, filters, or structured output.
- [Get page contents](contents.md) when you already have the URLs.
- [Get a cited answer](answer.md) when you want Exa to synthesize the sources.

The [official SDK quickstart](https://exa.ai/docs/sdks/quickstart) shows the equivalent workflow for Exa's Python and JavaScript SDKs.
