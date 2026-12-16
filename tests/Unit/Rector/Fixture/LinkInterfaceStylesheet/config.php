<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\LegacyInterface\LinkInterfaceStylesheetRector;

return RectorConfig::configure()->withRules([LinkInterfaceStylesheetRector::class]);
