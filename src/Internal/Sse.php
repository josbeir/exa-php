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
                    $line = substr($line, offset: 3);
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

            [$field, $value] = array_pad(explode(':', $line, limit: 2), length: 2, value: '');
            if (str_starts_with($value, ' ')) {
                $value = substr($value, offset: 1);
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
    }

    /**
     * @param iterable<string> $chunks
     * @return Generator<int, string>
     */
    private static function lines(iterable $chunks): Generator
    {
        $line = '';
        $skipLf = false;
        foreach ($chunks as $chunk) {
            $offset = 0;
            $length = strlen($chunk);
            while ($offset < $length) {
                if ($skipLf) {
                    $skipLf = false;
                    if ($chunk[$offset] === "\n") {
                        $offset++;
                        continue;
                    }
                }

                $lineLength = strcspn($chunk, characters: "\r\n", offset: $offset);
                $line .= substr($chunk, $offset, $lineLength);
                $offset += $lineLength;
                if ($offset === $length) {
                    break;
                }

                // CR already ends the line. Consume an optional LF when the next byte arrives.
                $skipLf = $chunk[$offset] === "\r";
                $offset++;
                yield $line;
                $line = '';
            }
        }
    }
}
