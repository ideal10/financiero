<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Tools\Rector\GuardCountableArgumentRector;

return RectorConfig::configure()->withRules([GuardCountableArgumentRector::class]);
