<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionLiquidacion;

/**
 * Voids the type 18 voucher booked for a forgiveness AMS annulled. Idempotent:
 * one already reversed answers ok untouched, and so does one never booked,
 * which can no longer be booked in that `booking_cycle`.
 */
AmsEndpoint::post('forgiveness-voucher-reversal', static fn (AmsRequest $request): AmsAnswer => ContabilizacionLiquidacion::reverse(
    $request->mysqli(),
    $request,
    'forgiveness_consecutive',
    ContabilizacionLiquidacion::FORGIVENESS,
));
