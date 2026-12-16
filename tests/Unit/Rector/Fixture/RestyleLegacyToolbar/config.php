<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\LegacyInterface\RestyleLegacyToolbarRector;

return RectorConfig::configure()->withRules([RestyleLegacyToolbarRector::class]);
