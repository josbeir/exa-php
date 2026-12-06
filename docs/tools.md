# Give a model access to Exa

Use `$exa->tools` for provider-neutral definitions. Use `$exa->openai`, `$exa->openai->responses`, or `$exa->anthropic` to get the definition shape your model API expects.

```php
<?php

$tool = $exa->openai->responses->webSearch();
$definition = $tool->jsonSerialize();
```

Send the definition with your model request. Hand the returned calls to `handleToolCalls()` for OpenAI or `handleToolUse()` for Anthropic, then send the resulting items back to the model. Call `execute()` for the typed Exa response or `run()` for text formatted for the model. Create a `getContents()` tool to let the model fetch known URLs.

See Exa’s [upstream tool examples](https://github.com/exa-labs/exa-js/tree/v2.30.0#web-search-and-contents-tools).
