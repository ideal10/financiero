<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionLiquidacion;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;

/**
 * Books an AMS forgiveness (prescripción) as comprobante type 18: one line per
 * forgiven fiscal year and concept, from the assessments AMS sends (see
 * ContabilizacionLiquidacion). Idempotent on `forgiveness_consecutive`.
 */
AmsEndpoint::post('forgiveness-vouchers', static function (AmsRequest $request): AmsAnswer {
    $con = $request->mysqli();

    return AmsAnswer::booked(ContabilizacionLiquidacion::book(
        $con,
        $request->input,
        'forgiveness_consecutive',
        ContabilizacionLiquidacion::FORGIVENESS,
        'Prescripcion',
        UsuarioAms::guard($con, $request->input)
    ));
});
