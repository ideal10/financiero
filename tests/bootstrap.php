<?php

declare(strict_types=1);

use Dotenv\Dotenv;

require __DIR__.'/../vendor/autoload.php';

// Keep the suite independent of the developer's `.env` and of the container's
// environment: tests set the variables they need. The autoload has already
// loaded `.env` (app/Helpers.php), and paratest's workers inherit what their
// parent loaded through putenv(), so every setting `.env.example` or `.env`
// names is cleared from all three places env() reads. PHPUnit runs this
// bootstrap again in each separate process.
$settings = [];
foreach ([__DIR__.'/../.env.example', __DIR__.'/../.env'] as $file) {
    if (is_file($file)) {
        $settings += Dotenv::parse((string) file_get_contents($file));
    }
}
foreach (array_keys($settings) as $key) {
    putenv($key);
    unset($_ENV[$key], $_SERVER[$key]);
}
unset($settings, $file, $key);
