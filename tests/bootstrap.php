<?php

declare(strict_types=1);

use App\Env;

require __DIR__.'/../vendor/autoload.php';

// Keep the suite independent of the developer's `.env`: tests set the
// variables they need, so mark App\Env as loaded before any of them can read
// the file. PHPUnit runs this bootstrap again in each separate process.
(new ReflectionProperty(Env::class, 'loaded'))->setValue(null, true);
