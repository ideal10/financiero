<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionLiquidacion;

/**
 * Books an AMS forgiveness (prescripción) as comprobante type 18: one line per
 * forgiven fiscal year and concept, from the assessments AMS sends (see
 * ContabilizacionLiquidacion). Idempotent on `forgiveness_consecutive` and
 * `booking_cycle` (see RegistroContable).
 */
AmsEndpoint::post('forgiveness-vouchers', static fn (AmsRequest $request): AmsAnswer => ContabilizacionLiquidacion::book(
    $request->mysqli(),
    $request,
    'forgiveness_consecutive',
    ContabilizacionLiquidacion::FORGIVENESS,
    'Prescripcion',
), takesDryRun: true);
