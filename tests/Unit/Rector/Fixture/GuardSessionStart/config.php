<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Tools\Rector\GuardSessionStartRector;

return RectorConfig::configure()->withRules([GuardSessionStartRector::class]);
