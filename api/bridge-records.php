<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\PuenteAms\RegistrosPuente;

/**
 * What this side holds of the bridge, a page at a time, for AMS's daily
 * comparison: `kind` is `invoices`, `bookings` or `receipts` (RegistrosPuente).
 */
AmsEndpoint::get('bridge-records', static fn (AmsRequest $request): AmsAnswer => (new RegistrosPuente($request))->page());
