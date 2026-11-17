<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Tools\Rector\GuardDateFormatArgumentRector;

return RectorConfig::configure()->withRules([GuardDateFormatArgumentRector::class]);
