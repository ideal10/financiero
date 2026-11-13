<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Tools\Rector\CastNumberFormatArgumentRector;

return RectorConfig::configure()->withRules([CastNumberFormatArgumentRector::class]);
