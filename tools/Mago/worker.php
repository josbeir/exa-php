<?php

declare(strict_types=1);

use Exa\Development\Mago\Linter\MultilineDocblockRule;
use Mago\Sdk\Extension;
use Mago\Sdk\Worker;

require dirname(__DIR__, levels: 2) . '/vendor/autoload.php';
require __DIR__ . '/Linter/MultilineDocblockRule.php';

new Worker(new Extension(
    identifier: 'josbeir/exa-php-sdk',
    name: 'Exa PHP SDK rules',
    version: '1.0.0',
    linterRules: [new MultilineDocblockRule()],
))->run();
