# Search the web

Call `search()` to find web pages using a natural-language query. The same request can return text or excerpts from the pages it finds.

The examples below use the `$exa` client from the [quickstart](quickstart.md).

## Find sources and excerpts

Highlights work well when you need enough context to assess a source or pass it to a model.

```php
<?php

use Exa\Contents\ContentsOptions;
use Exa\Search\SearchOptions;

$response = $exa->search('How do cities keep trees alive during heat waves?', new SearchOptions(
    contents: new ContentsOptions(highlights: true),
));

foreach ($response->results as $source) {
    echo $source->title ?? $source->url, PHP_EOL;
    echo $source->url, PHP_EOL;
    echo implode(PHP_EOL, $source->highlights), PHP_EOL;
}
```

Treat `title`, `author`, `publishedDate`, `text`, and `summary` as optional. The result always includes `url`. New server fields remain available through `jsonSerialize()`.

## Choose how much page content to fetch

| What you need | Set `SearchOptions::$contents` to |
| --- | --- |
| Query-relevant excerpts | `new ContentsOptions(highlights: true)` |
| Page text up to a size limit | `new ContentsOptions(text: (object) ['maxCharacters' => 2_000])` |
| Links and metadata | `false` |
| The PHP SDK default | Omit `contents` to request text up to 10,000 characters per result |

The default text request comes from the PHP SDK. Pass a `ContentsOptions` object to choose the fields for this search. See [Get page contents](contents.md) for extraction options.

## Describe the goal or constrain the results

Use `objective` when search is one step in a larger task. The query describes the pages to find. The objective explains how you will use them.

```php
<?php

use Exa\Contents\ContentsOptions;
use Exa\Search\SearchOptions;

$response = $exa->search('Municipal programs that cool residential streets', new SearchOptions(
    objective: 'Collect examples for a city planning brief. Prefer municipal reports with measured outcomes.',
    contents: new ContentsOptions(highlights: true),
));
```

Set a domain list or publication date range when it is a hard requirement. Date bounds apply to the page's publication date. `maxAgeHours` on `ContentsOptions` controls the freshness of the retrieved copy. The [Search best practices](https://exa.ai/docs/search/best-practices) guide explains when to add filters or change search modes.

## Ask for structured output

Use `outputSchema` when your application needs particular fields synthesized from the search. Build JSON objects as `stdClass` values and use PHP lists for JSON arrays. Read the resulting envelope from `$response->output`.

```php
<?php

use Exa\Contents\ContentsOptions;
use Exa\Search\SearchOptions;

$schema = (object) [
    'type' => 'object',
    'properties' => (object) [
        'findings' => (object) [
            'type' => 'array',
            'items' => (object) ['type' => 'string'],
        ],
    ],
    'required' => ['findings'],
];

$response = $exa->search('Measured effects of street trees on urban temperatures', new SearchOptions(
    contents: new ContentsOptions(highlights: true),
    outputSchema: $schema,
));

if ($response->output !== null) {
    echo json_encode($response->output, JSON_THROW_ON_ERROR), PHP_EOL;
}
```

Use `SearchType` for known modes. `SearchType::Auto` is a starting point for retrieval. The [Deep Search guide](https://exa.ai/docs/search/deep-search) describes the structured output envelope and how to select a mode for more complex synthesis.

## Read updates as they arrive

Use `streamSearch()` to iterate over synthesized text and other updates. The lite search mode cannot stream. See [Streaming](streaming.md) for chunk fields and cleanup.

For wire fields and limits, see the [Search API reference](https://exa.ai/docs/reference/search). Exa also documents [Decisions](https://exa.ai/docs/search/decisions) for typed questions about retrieved sources and [Snapshot](https://exa.ai/docs/search/snapshot) for historical page content.
