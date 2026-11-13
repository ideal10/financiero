<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Tools\Rector\GuardLegacyArrayArgumentRector;

return RectorConfig::configure()->withRules([GuardLegacyArrayArgumentRector::class]);
