# Get an answer with citations

Call `answer()` with a question. Read the answer and loop through its citations. If you supply a JSON Schema in `AnswerOptions`, a structured answer is available as a PHP object.

```php
<?php

$response = $exa->answer('What is a heat pump?');

foreach ($response->citations as $source) {
    echo $source->url, PHP_EOL;
}
```

Use `streamAnswer()` to render text as it arrives. The [streaming example](examples/stream-answer.php) prints answer text. Run it with `(require "docs/examples/stream-answer.php")($exa);`. See the [official Answer reference](https://exa.ai/docs/reference/answer).
