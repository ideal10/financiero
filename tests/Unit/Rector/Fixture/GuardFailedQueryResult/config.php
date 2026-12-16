<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\GuardFailedQueryResultRector;

return RectorConfig::configure()->withRules([GuardFailedQueryResultRector::class]);
