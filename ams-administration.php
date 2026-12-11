<?php

require __DIR__ . '/vendor/autoload.php';

use AMS\Embed;

// Served for /ams-administration and /ams-administration/<AMS path> (see docker/Caddyfile and .htaccess).
Embed::module('administration');
