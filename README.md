# Exa PHP SDK

Search the web, retrieve page contents, and get answers with citations from PHP 8.4+. This community SDK follows the current API surface in [exa-js 2.30.0](https://github.com/exa-labs/exa-js/tree/v2.30.0).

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
