<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\DropUnboundQueryValuesRector;

/**
 * See DropUnboundQueryValuesRector. Checks the migrations by default; pass
 * other paths to check them instead.
 *
 * Run: vendor/bin/rector process --config=app/Console/Rector/config/drop-unbound-query-values.php --dry-run
 */
return RectorConfig::configure()
    ->withPaths([__DIR__.'/../../../../Database/Migraciones'])
    ->withFileExtensions(['php', 'inc'])
    ->withRules([DropUnboundQueryValuesRector::class]);
