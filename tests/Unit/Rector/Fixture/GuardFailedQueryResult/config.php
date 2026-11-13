<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Tools\Rector\GuardFailedQueryResultRector;

return RectorConfig::configure()->withRules([GuardFailedQueryResultRector::class]);
