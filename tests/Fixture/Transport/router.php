<?php

declare(strict_types=1);

if (($_SERVER['HTTP_ACCEPT'] ?? '') !== 'text/event-stream') {
    header('Content-Type: application/json');
    echo '{"results":[{"url":"https://example.test/loopback"}]}';
    return;
}

header('Content-Type: text/event-stream');
if (($_GET['scenario'] ?? '') === 'startup-delay') {
    usleep(300_000);
}

echo "data: {\"choices\":[{\"delta\":{\"content\":\"first\"}}]}\n";
flush();
echo "\n";
flush();
usleep(300_000);
echo "data: {\"choices\":[{\"delta\":{\"content\":\"second\"}}]}\n\ndata: [DONE]\n\n";
flush();
