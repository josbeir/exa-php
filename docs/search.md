# Search the web

Call `search()` with a natural-language query. Add an `objective` when the search is one step in a larger task. Use `SearchOptions` to configure the search mode, filters, and content extraction.

```php
<?php

use Exa\Contents\ContentsOptions;
use Exa\Search\SearchOptions;
use Exa\Search\SearchType;

$result = $exa->search('Rooftop solar performance in Belgium', new SearchOptions(
    type: SearchType::Auto,
    contents: new ContentsOptions(highlights: true),
));
```

By default, the PHP SDK requests text capped at 10,000 characters for each result. Pass `contents: false` for result metadata. Pass a JSON Schema object in `outputSchema` when you need structured synthesis. Use `streamSearch()` for incremental content.

See the official docs for [Search](https://exa.ai/docs/reference/search), [structured output](https://exa.ai/docs/search/deep-search), [Decisions](https://exa.ai/docs/search/decisions), and [Snapshot](https://exa.ai/docs/search/snapshot).
