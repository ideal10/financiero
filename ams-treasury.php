<?php

require __DIR__ . '/vendor/autoload.php';

use AMS\Embed;

// Served for /ams-treasury and /ams-treasury/<AMS path> (see docker/Caddyfile and .htaccess).
Embed::module('treasury');
