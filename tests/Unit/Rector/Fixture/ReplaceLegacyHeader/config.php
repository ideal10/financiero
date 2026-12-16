<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\LegacyInterface\ReplaceLegacyHeaderRector;

return RectorConfig::configure()->withRules([ReplaceLegacyHeaderRector::class]);
