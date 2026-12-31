<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionLiquidacion;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

/**
 * Voids the type 32/33 voucher booked for an exoneration or exemption AMS
 * annulled. Idempotent: one already reversed answers ok untouched, and so does
 * one never booked, which can no longer be booked in that `booking_cycle`.
 */
AmsEndpoint::post('exemption-voucher-reversal', static function (AmsRequest $request): AmsAnswer {
    $voucherType = match ($request->input['kind'] ?? null) {
        'exoneration' => ContabilizacionLiquidacion::EXONERATION,
        'exemption' => ContabilizacionLiquidacion::EXEMPTION,
        default => throw new InvalidPayloadException('kind debe ser exoneration o exemption.'),
    };

    return ContabilizacionLiquidacion::reverse($request->mysqli(), $request, 'exemption_consecutive', $voucherType);
});
