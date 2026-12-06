<?php

declare(strict_types=1);

$report = $argv[1] ?? '';
if (!is_file($report)) {
    fwrite(STDERR, data: "A Clover coverage report is required.\n");
    exit(1);
}

libxml_use_internal_errors(true);
$xml = simplexml_load_file($report, options: LIBXML_NONET);
if ($xml === false || $xml->getName() !== 'coverage' || $xml->project->metrics->count() !== 1) {
    fwrite(STDERR, data: "The Clover report is invalid.\n");
    exit(1);
}

$metrics = $xml->project->metrics;
$total = filter_var((string) $metrics['statements'], FILTER_VALIDATE_INT);
$covered = filter_var((string) $metrics['coveredstatements'], FILTER_VALIDATE_INT);
if ($total === false || $total <= 0 || $covered === false || $covered < 0 || $covered > $total) {
    fwrite(STDERR, data: "The Clover report has invalid line counts.\n");
    exit(1);
}

printf("Line coverage: %.2f%% (%d of %d). Required: 95.0%%.\n", (100 * $covered) / $total, $covered, $total);
exit(($covered * 100) >= (95 * $total) ? 0 : 1);
