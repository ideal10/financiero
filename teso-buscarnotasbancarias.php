<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

// The screen that replaced this page, whose controllers were deleted in 2025.
header('Location: '.App\Request::appBaseUrl(__DIR__).'/tesoreria/pagos/notas-bancarias/buscar', true, 302);
