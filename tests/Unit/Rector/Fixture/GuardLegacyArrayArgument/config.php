<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\GuardLegacyArrayArgumentRector;

return RectorConfig::configure()->withRules([GuardLegacyArrayArgumentRector::class]);
