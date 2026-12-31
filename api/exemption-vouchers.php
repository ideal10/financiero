<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionLiquidacion;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

/**
 * Books an AMS exoneration (comprobante type 32) or exemption (type 33), the types
 * the legacy teso-exoneracionpredios.php screen used: one line per fiscal year
 * and concept, from the assessments AMS sends (see ContabilizacionLiquidacion).
 * Idempotent on `kind`, `exemption_consecutive` and `booking_cycle` (see
 * RegistroContable).
 */
// The labels start each voucher line description, accounting data kept in Spanish.
AmsEndpoint::post('exemption-vouchers', static function (AmsRequest $request): AmsAnswer {
    [$voucherType, $label] = match ($request->input['kind'] ?? null) {
        'exoneration' => [ContabilizacionLiquidacion::EXONERATION, 'Exoneracion'],
        'exemption' => [ContabilizacionLiquidacion::EXEMPTION, 'Exento'],
        default => throw new InvalidPayloadException('kind debe ser exoneration o exemption.'),
    };

    return ContabilizacionLiquidacion::book($request->mysqli(), $request, 'exemption_consecutive', $voucherType, $label);
}, takesDryRun: true);
