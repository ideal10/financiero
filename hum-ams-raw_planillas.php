<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

require __DIR__ . '/vendor/autoload.php';

use AMS\Embed;

Embed::create('office/human_resources/payroll_sheets', 'hum', ':: IDEAL 10 - Gestión humana');
