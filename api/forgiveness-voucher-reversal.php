<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionLiquidacion;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;

/**
 * Voids the type 18 voucher booked for a forgiveness AMS annulled. Idempotent:
 * a forgiveness never booked, or already reversed, answers ok untouched.
 */
AmsEndpoint::post('forgiveness-voucher-reversal', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;

    if (! isset($input['forgiveness_consecutive']) || ! is_numeric($input['forgiveness_consecutive'])) {
        throw new InvalidPayloadException('forgiveness_consecutive es obligatorio y debe ser numérico.');
    }

    $con = $request->mysqli();

    return AmsAnswer::reversed(ContabilizacionLiquidacion::reverse(
        $con,
        ContabilizacionLiquidacion::FORGIVENESS,
        (int) $input['forgiveness_consecutive'],
        UsuarioAms::guard($con, $input)
    ));
});
