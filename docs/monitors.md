# Monitor changes over time

| What you want to track | Use |
| --- | --- |
| New pages matching a recurring search | Search Monitors via `$exa->monitors` |
| Changes to named fields for known organizations | Agent Monitors via `$exa->agent->monitors` (beta) |

## Schedule a search and receive a webhook

A Search Monitor runs a query on a schedule and sends newly discovered matches to your webhook. Replace the example webhook URL with an HTTPS endpoint your application controls.

```php
<?php

use Exa\Monitors\CreateMonitor;
use Exa\Monitors\MonitorSearch;
use Exa\Monitors\Trigger;
use Exa\Monitors\Webhook;

$monitors = $exa->monitors;
$monitor = $monitors->create(new CreateMonitor(
    search: new MonitorSearch('Updates to Belgian energy policy'),
    webhook: new Webhook('https://example.com/exa/webhook'),
    trigger: new Trigger('1d'),
));

echo $monitor->id, PHP_EOL;
```

Save the monitor ID. If the response includes a `webhookSecret`, store it securely for signature verification. See Exa's [Monitors guide](https://exa.ai/docs/monitors/quickstart) for webhook payloads, verification, and supported intervals.

### Inspect or change the schedule

Call `trigger($monitorId)` to run the search immediately. Read `runs->list($monitorId)` for recent runs or `runs->get($monitorId, $runId)` for a single run.

Supply only the fields you want to change in `UpdateMonitor`. For fields that allow clearing, passing `null` sends a JSON null. This example removes the recurring schedule.

```php
<?php

use Exa\Monitors\UpdateMonitor;

$monitor = $monitors->update($monitor->id, new UpdateMonitor(trigger: null));
```

The [Update a monitor reference](https://exa.ai/docs/reference/monitors/update-a-monitor) lists the fields you can update and their accepted values.

## Track fields for known entities

An Agent Monitor tracks a set of fields for named entities. The PHP client adds the preview header when you call this beta resource.

```php
<?php

use Exa\Agent\Monitors\CreateMonitor;
use Exa\Agent\Monitors\Entity;
use Exa\Agent\Monitors\Field;

$monitors = $exa->agent->monitors;
$monitor = $monitors->create(new CreateMonitor(
    cadence: '7d',
    entities: [new Entity('PHP Foundation', 'thephp.foundation')],
    fields: [new Field('announcements', 'Recent announcements published by the foundation.')],
));

echo $monitor->id, PHP_EOL;
```

Use the monitor ID to read its progress with `get()`. The subclients expose the tracked data.

| Subclient | What it does |
| --- | --- |
| `entities` | Add or list tracked entities |
| `changes` | Read field changes, optionally since a timestamp |
| `backtests` | Run the same kind of extraction over a past time window |

For retryable creation, pass an `idempotencyKey` generated for that logical operation and reuse it when retrying. To see the beta workflow end to end, refer to Exa's [Agent Monitors example](https://github.com/exa-labs/exa-js#agent-monitors-beta).
