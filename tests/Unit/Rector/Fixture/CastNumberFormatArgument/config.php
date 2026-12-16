<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\CastNumberFormatArgumentRector;

return RectorConfig::configure()->withRules([CastNumberFormatArgumentRector::class]);
