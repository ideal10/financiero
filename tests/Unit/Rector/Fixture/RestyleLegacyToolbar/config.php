<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Tools\Rector\LegacyInterface\RestyleLegacyToolbarRector;

return RectorConfig::configure()->withRules([RestyleLegacyToolbarRector::class]);
