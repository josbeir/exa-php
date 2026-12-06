<?php

declare(strict_types=1);

namespace Exa\Internal;

use Generator;

/** @internal Parses Exa server-sent events without buffering entire responses. */
final class Sse
{
    /**
     * @param iterable<string> $chunks
     * @return Generator<int, array{event: ?string, id: ?string, data: string}>
     */
    public static function frames(iterable $chunks): Generator
    {
        $data = [];
        $event = null;
        $id = null;
        $first = true;

        foreach (self::lines($chunks) as $line) {
            if ($first) {
                $first = false;
                if (str_starts_with($line, "\xEF\xBB\xBF")) {
                    $line = substr($line, 3);
                }
            }

            if ($line === '') {
                if ($data !== []) {
                    yield ['event' => $event, 'id' => $id, 'data' => implode("\n", $data)];
                }

                $event = null;
                $id = null;
                $data = [];
                continue;
            }

            [$field, $value] = array_pad(explode(':', $line, 2), 2, '');
            if (str_starts_with($value, ' ')) {
                $value = substr($value, 1);
            }

            switch ($field) {
                case 'data':
                    $data[] = $value;
                    break;
                case 'event':
                    $event = $value;
                    break;
                case 'id':
                    $id = $value;
                    break;
            }
        }

        if ($data !== []) {
            yield ['event' => $event, 'id' => $id, 'data' => implode("\n", $data)];
        }
    }

    /**
     * @param iterable<string> $chunks
     * @return Generator<int, string>
     */
    private static function lines(iterable $chunks): Generator
    {
        $buffer = '';
        foreach ($chunks as $chunk) {
            $buffer .= $chunk;
            $offset = 0;
            $length = strlen($buffer);
            while ($offset < $length) {
                $end = $offset + strcspn($buffer, "\r\n", $offset);
                if ($end === $length || $end === ($length - 1) && $buffer[$end] === "\r") {
                    break;
                }

                yield substr($buffer, $offset, $end - $offset);
                $offset = $end + ($buffer[$end] === "\r" && ($buffer[$end + 1] ?? '') === "\n" ? 2 : 1);
            }

            $buffer = substr($buffer, $offset);
        }

        if ($buffer !== '') {
            yield rtrim($buffer, "\r");
        }
    }
}
