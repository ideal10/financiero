<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\GuardCountableArgumentRector;

return RectorConfig::configure()->withRules([GuardCountableArgumentRector::class]);
