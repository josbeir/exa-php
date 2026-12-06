# Get page contents

Call `getContents()` to extract readable content from URLs you already have. Pass a single URL, a list of URLs, or the result list from `search()`. To discover URLs first, [search the web](search.md).

## Fetch text from known URLs

```php
<?php

use Exa\Contents\ContentsOptions;

$response = $exa->getContents(
    ['https://www.php.net/releases/8.4/en.php'],
    new ContentsOptions(text: (object) ['maxCharacters' => 2_000]),
);

foreach ($response->results as $page) {
    echo $page->title ?? $page->url, PHP_EOL;
    echo $page->text ?? '', PHP_EOL;
}
```

## Pick the fields you need

| Option | Use it to |
| --- | --- |
| `text: true` | Read the extracted page text |
| `text: (object) ['maxCharacters' => 2_000]` | Read text within a per-page size limit |
| `highlights: true` | Pull short excerpts |
| `summary: true` | Get a plain-language summary |

Options can be combined in one `ContentsOptions`. If you have search results already, reuse the sources as input, for example `$exa->getContents($search->results, new ContentsOptions(summary: true))`.

## Check for partial failures

A successful response can include pages that could not be fetched. Read `$response->results` for the pages Exa extracted and `$response->statuses` for per-URL outcomes.

```php
<?php

foreach ($response->statuses as $status) {
    if (($status->status ?? null) === 'error') {
        echo json_encode($status, JSON_THROW_ON_ERROR), PHP_EOL;
    }
}
```

Keep the status objects when you need to explain which URLs failed. For the available flags, cache freshness settings, and status fields, see the [Contents API reference](https://exa.ai/docs/reference/get-contents).
