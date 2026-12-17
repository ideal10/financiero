<?php

declare(strict_types=1);

use App\Console\Rector\InvertFailureResponseGuardRector;
use Rector\Config\RectorConfig;

return RectorConfig::configure()->withRules([InvertFailureResponseGuardRector::class]);
