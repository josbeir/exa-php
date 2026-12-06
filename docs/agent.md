# Start an Agent run

Use Agent for research, list-building, or enrichment. Pass a query, an effort level, and the JSON Schema you want the output to match.

```php
<?php

use Exa\Agent\AgentEffort;
use Exa\Agent\CreateRun;

$run = $exa->agent->runs->create(new CreateRun(
    query: 'Find recent public reports on battery recycling.',
    effort: AgentEffort::Auto,
));
```

Get the run with `get()` or wait for a terminal state with `pollUntilFinished()`. Use `createAndWait()` to start and wait in one call. It throws a typed exception when the run fails or is cancelled. Use `createStream()` for live events and `events->list()` for stored events. Use `stop()` to request partial output, `cancel()` to cancel the run, and `delete()` to remove it.

See the [official Agent guide](https://exa.ai/docs/agent/quickstart) and [run event reference](https://exa.ai/docs/reference/agent-api/list-run-events).
