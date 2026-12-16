<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\GuardSessionStartRector;

return RectorConfig::configure()->withRules([GuardSessionStartRector::class]);
