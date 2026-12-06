<?php

declare(strict_types=1);

$listener = stream_socket_server('tcp://127.0.0.1:0');
if ($listener === false) {
    throw new RuntimeException('Could not bind the chunked SSE fixture.');
}

echo 'http://', stream_socket_get_name($listener, remote: false), PHP_EOL;
$connection = stream_socket_accept($listener, timeout: 5);
fclose($listener);
if ($connection === false) {
    throw new RuntimeException('The chunked SSE fixture did not receive a connection.');
}

stream_set_timeout($connection, seconds: 5);
$bodyLength = 0;
while (($header = fgets($connection)) !== false && $header !== "\r\n") {
    if (!str_starts_with(strtolower($header), 'content-length:')) {
        continue;
    }

    $bodyLength = (int) substr($header, strlen('Content-Length:'));
}
if ($bodyLength > 0) {
    stream_get_contents($connection, $bodyLength);
}

$first = "data: {\"choices\":[{\"delta\":{\"content\":\"first\"}}]}\n\n";
$second = "data: {\"choices\":[{\"delta\":{\"content\":\"second\"}}]}\n\ndata: [DONE]\n\n";
$gzip = deflate_init(ZLIB_ENCODING_GZIP);
if ($gzip === false) {
    throw new RuntimeException('Could not initialize the compressed SSE fixture.');
}
$first = deflate_add($gzip, $first, ZLIB_SYNC_FLUSH);
$second = deflate_add($gzip, $second, ZLIB_FINISH);
if ($first === false || $second === false) {
    throw new RuntimeException('Could not compress the SSE fixture.');
}

$headers = "HTTP/1.1 200 OK\r\nContent-Type: text/event-stream\r\nTransfer-Encoding: chunked\r\nContent-Encoding: gzip\r\n\r\n";
fwrite($connection, $headers . dechex(strlen($first)) . "\r\n" . $first . "\r\n");
usleep(700_000);
fwrite($connection, dechex(strlen($second)) . "\r\n" . $second . "\r\n0\r\n\r\n");
fclose($connection);
