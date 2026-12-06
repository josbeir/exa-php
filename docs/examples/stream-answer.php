<?php

declare(strict_types=1);

use Exa\Exa;

return static function (Exa $exa): void {
    $stream = $exa->streamAnswer('What is a heat pump?');
    try {
        foreach ($stream as $chunk) {
            echo $chunk->content ?? '';
        }
    } finally {
        $stream->close();
    }
};
