# Run research with Exa Agent

Use Agent for research that takes several steps, such as comparing reports, building lists, or enriching records. Start a run and store its ID. You can retrieve it later from another PHP process.

## Start a run

Set a clear research task in `CreateRun::$query`. Add an output schema when your application needs a particular response shape.

```php
<?php

use Exa\Agent\CreateRun;

$task = new CreateRun(
    query: 'Find recent public reports on battery recycling and summarize the findings that have primary sources.',
    outputSchema: (object) [
        'type' => 'object',
        'properties' => (object) [
            'findings' => (object) [
                'type' => 'array',
                'items' => (object) ['type' => 'string'],
            ],
        ],
        'required' => ['findings'],
    ],
);

$runs = $exa->agent->runs;
$run = $runs->create($task);
echo $run->id, PHP_EOL;
```

Read `$run->status` to track progress and `$run->output` for the available output envelope. The [Agent guide](https://exa.ai/docs/agent/quickstart) describes the output shape, effort levels, and optional budget.

## Retrieve the result

Choose how your application waits for a result.

| I want to… | Call |
| --- | --- |
| Check progress once | `$runs->get($runId)` |
| Wait for a run I already started | `$runs->pollUntilFinished($runId)` |
| Start a new run and wait in the same process | `$runs->createAndWait($task)` |
| Start a run and receive events as they happen | `$runs->createStream($task)` |
| Inspect events from an existing run | `$runs->events->list($runId)` |

`pollUntilFinished()` returns the run when it is `completed`, `failed`, or `cancelled`. Check its status before consuming the output.

```php
<?php

use Exa\Agent\WaitOptions;

$finished = $runs->pollUntilFinished($run->id, new WaitOptions(
    intervalMs: 2_000,
    timeoutMs: 180_000,
));

if ($finished->status === 'completed') {
    echo json_encode($finished->output, JSON_THROW_ON_ERROR), PHP_EOL;
}
```

`createAndWait()` throws `RunFailedException` or `RunCancelledException` on those terminal states. Both exceptions provide the run in `$exception->run`.

`WaitOptions::$timeoutMs` sets the SDK's polling deadline. The SDK checks it before and after each poll. Configure the HTTP client's network timeout to bound each in-flight poll. The Agent run can continue on Exa after the SDK stops polling. [HTTP deadlines](transport.md#override-one-request)

## Continue or stop an existing run

- To ask a follow-up question with prior context, create a new `CreateRun` with `previousRunId: $run->id`.
- To request a graceful stop and any partial output, call `$runs->stop($run->id)` and check the returned state.
- To cancel a run on Exa, call `$runs->cancel($run->id)`. Closing its local event stream releases the HTTP connection.

For live progress, see [Stream Agent events](streaming.md#stream-agent-events). For server fields and the event log, see [Agent best practices](https://exa.ai/docs/agent/best-practices) and the [List run events reference](https://exa.ai/docs/reference/agent-api/list-run-events).
