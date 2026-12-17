<?php

declare(strict_types=1);

use App\Console\Rector\InvertFailureResponseGuardRector;
use Rector\Config\RectorConfig;

/**
 * Puts the `$arrResponse = ["status" => false, ...]` branch of the legacy
 * controllers first, as a guard (same behaviour, see the rule). Run Pint
 * after it.
 *
 * Run: vendor/bin/rector process --config=app/Console/Rector/config/invert-failure-response-guards.php app/Http/Controllers
 */
return RectorConfig::configure()
    ->withParallel(900, 8, 10)
    ->withRules([InvertFailureResponseGuardRector::class]);
