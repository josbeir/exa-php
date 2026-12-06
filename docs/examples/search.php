<?php

declare(strict_types=1);

use Exa\Contents\ContentsOptions;
use Exa\Exa;
use Exa\Search\SearchOptions;

return static function (Exa $exa): void {
    $response = $exa->search(
        'Recent developments in fusion energy',
        new SearchOptions(contents: new ContentsOptions(highlights: true)),
    );

    foreach ($response->results as $source) {
        echo $source->url, PHP_EOL;
        foreach ($source->highlights as $highlight) {
            echo $highlight, PHP_EOL;
        }
    }
};
