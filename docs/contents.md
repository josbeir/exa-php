# Get page contents

Pass one URL, a list of URLs, or a list of previous search results to `getContents()`. Use `ContentsOptions` to select text, highlights, or summaries.

```php
<?php

use Exa\Contents\ContentsOptions;

$response = $exa->getContents(['https://example.com'], new ContentsOptions(
    text: (object) ['maxCharacters' => 2_000],
));
```

Read `results` for extracted pages and `statuses` for the outcome of each URL, including partial failures. See the [official Contents reference](https://exa.ai/docs/reference/contents).
