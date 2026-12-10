<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Tools\Rector\DropUnboundQueryValuesRector;

return RectorConfig::configure()->withRules([DropUnboundQueryValuesRector::class]);
