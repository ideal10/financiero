<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Tools\Rector\LegacyInterface\ReplaceLegacyHeaderRector;

return RectorConfig::configure()->withRules([ReplaceLegacyHeaderRector::class]);
