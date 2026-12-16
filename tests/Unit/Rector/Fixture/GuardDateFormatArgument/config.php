<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\GuardDateFormatArgumentRector;

return RectorConfig::configure()->withRules([GuardDateFormatArgumentRector::class]);
