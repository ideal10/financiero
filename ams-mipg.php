<?php

require __DIR__ . '/vendor/autoload.php';

use AMS\Embed;

// Served for /ams-mipg and /ams-mipg/<AMS path> (see docker/Caddyfile and .htaccess).
Embed::module('mipg');
