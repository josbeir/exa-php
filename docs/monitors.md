# Monitor changes over time

## Search Monitors

Schedule a query and send new results to your webhook. Use `$exa->monitors->create()` with a `MonitorSearch`, a `Webhook`, and an optional `Trigger`.

```php
<?php

use Exa\Monitors\CreateMonitor;
use Exa\Monitors\MonitorSearch;
use Exa\Monitors\Trigger;
use Exa\Monitors\Webhook;

$monitor = $exa->monitors->create(new CreateMonitor(
    search: new MonitorSearch('Updates to Belgian energy policy'),
    webhook: new Webhook('https://example.com/exa/webhook'),
    trigger: new Trigger('1d'),
));
```

Use `trigger()` to run a monitor immediately, and `runs->list()` to inspect its history. See the [official Search Monitors reference](https://exa.ai/docs/reference/monitors/create-a-monitor).

## Agent Monitors beta

Use `$exa->agent->monitors` to track named fields for known entities. Calling this beta resource adds the Agent Monitors preview header. Use `entities` to add or list tracked entities, `changes` to read updates, and `backtests` to evaluate a past news window. Pass an `idempotencyKey` to reuse a monitor creation request after a retry. See the [pinned JavaScript Agent Monitors guide](https://github.com/exa-labs/exa-js/tree/v2.30.0#agent-monitors-beta).
