# Get an answer with citations

Call `answer()` when you want Exa to write a response grounded in web sources. For a list of sources you can analyze yourself, use [Search](search.md).

## Read the answer and its sources

```php
<?php

$response = $exa->answer('What is a heat pump?');

echo $response->answer, PHP_EOL;
foreach ($response->citations as $source) {
    echo $source->title ?? $source->url, PHP_EOL;
    echo $source->url, PHP_EOL;
}
```

A normal answer is a string. Each citation is a `SearchResult` with a URL and optional metadata. To include source text in the citations, pass `new AnswerOptions(text: true)` and read `$source->text`.

## Return a structured answer

Pass a JSON Schema when your code needs fields it can read directly. With `outputSchema` set, the answer can be a `stdClass`.

```php
<?php

use Exa\Answer\AnswerOptions;

$response = $exa->answer('What is a heat pump?', new AnswerOptions(
    outputSchema: (object) [
        'type' => 'object',
        'properties' => (object) [
            'definition' => (object) ['type' => 'string'],
        ],
        'required' => ['definition'],
    ],
));

if ($response->answer instanceof stdClass) {
    echo $response->answer->definition ?? '', PHP_EOL;
}
```

## Show text as it arrives

Use `streamAnswer()` to render partial text before generation finishes. See [Streaming](streaming.md) for a complete example that reads text and citations and closes the response.

See the [Answer API reference](https://exa.ai/docs/reference/answer) for server options and the response schema.
