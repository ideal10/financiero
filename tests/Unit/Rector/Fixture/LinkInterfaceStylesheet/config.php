<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Tools\Rector\LegacyInterface\LinkInterfaceStylesheetRector;

return RectorConfig::configure()->withRules([LinkInterfaceStylesheetRector::class]);
