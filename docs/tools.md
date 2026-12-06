# Give a model access to Exa

Add a web search or page contents tool to your model request. The SDK builds the tool definitions, runs calls through your Exa client, and formats the results for the model. Your application calls the model provider and manages the turn.

## Pick the client for your model API

| Model API | Build tools with | Handle calls with |
| --- | --- | --- |
| OpenAI Responses | `$exa->openai->responses` | `handleToolCalls()` |
| OpenAI Chat Completions | `$exa->openai` | `handleToolCalls()` |
| Anthropic Messages | `$exa->anthropic` | `handleToolUse()` |
| A custom runner | `$exa->tools` | `Tool::execute()` or `Tool::run()` |

Each tool builder supports `webSearch()` to find sources and `getContents()` to extract from known URLs. The web search tool asks the model for `query` and `objective` and requests highlights by default.

## Connect tools to OpenAI Responses

### 1. Send the tool definitions

Create tools once for the turn. Merge the definitions into the body you send to the Responses API.

```php
<?php

use Exa\Tools\Tool;

$helper = $exa->openai->responses;
$tools = [$helper->webSearch(), $helper->getContents()];

$toolDefinitions = array_map(
    static fn(Tool $tool): stdClass => $tool->jsonSerialize(),
    $tools,
);
```

### 2. Run the calls and return the results

After the model responds, pass its decoded response to the helper. Send the returned `function_call_output` items as continuation input in your next provider request. If the list is empty, the model has no matching tool calls to execute.

```php
<?php

$items = $helper->handleToolCalls($modelResponse, $tools);
```

For Chat Completions, pass the assistant message and append the returned `tool` messages. For Anthropic, pass the assistant message to `handleToolUse()` and return the generated `tool_result` blocks in a user message. See Exa's [OpenAI](https://exa.ai/docs/integrations/tool-calling/openai) and [Anthropic](https://exa.ai/docs/integrations/tool-calling/anthropic) tool calling guides for the provider request sequence.

## Run a tool directly

For a custom runner, call `execute()` to access the typed `SearchResponse`. Call `run()` to format the result for a model. `run()` turns execution exceptions into error text.

```php
<?php

$tool = $exa->tools->webSearch();
$result = $tool->execute([
    'query' => 'Measured effects of urban tree canopy on street temperatures',
    'objective' => 'Find reports with direct temperature measurements for a city planning brief.',
]);

foreach ($result->results as $source) {
    echo $source->url, PHP_EOL;
}
```
