<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use App\Console\Rector\DropUnboundQueryValuesRector;

return RectorConfig::configure()->withRules([DropUnboundQueryValuesRector::class]);
