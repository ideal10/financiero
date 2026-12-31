<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionLiquidacion;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;

/**
 * Books an AMS exoneration (comprobante type 32) or exemption (type 33), the types
 * the legacy teso-exoneracionpredios.php screen used: one line per fiscal year
 * and concept, from the assessments AMS sends (see ContabilizacionLiquidacion).
 * Idempotent on `kind` + `exemption_consecutive`.
 */
// The labels start each voucher line description, accounting data kept in Spanish.
AmsEndpoint::post('exemption-vouchers', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;
    [$voucherType, $label] = match ($input['kind'] ?? null) {
        'exoneration' => [ContabilizacionLiquidacion::EXONERATION, 'Exoneracion'],
        'exemption' => [ContabilizacionLiquidacion::EXEMPTION, 'Exento'],
        default => throw new InvalidPayloadException('kind debe ser exoneration o exemption.'),
    };
    $con = $request->mysqli();

    return AmsAnswer::booked(ContabilizacionLiquidacion::book($con, $input, 'exemption_consecutive', $voucherType, $label, UsuarioAms::guard($con, $input)));
});
