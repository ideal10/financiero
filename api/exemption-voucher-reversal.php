<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionLiquidacion;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;

/**
 * Voids the type 32/33 voucher booked for an exoneration or exemption AMS
 * annulled. Idempotent: one never booked, or already reversed, answers ok
 * untouched.
 */
AmsEndpoint::post('exemption-voucher-reversal', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;
    $voucherType = match ($input['kind'] ?? null) {
        'exoneration' => ContabilizacionLiquidacion::EXONERATION,
        'exemption' => ContabilizacionLiquidacion::EXEMPTION,
        default => throw new InvalidPayloadException('kind debe ser exoneration o exemption.'),
    };

    if (! isset($input['exemption_consecutive']) || ! is_numeric($input['exemption_consecutive'])) {
        throw new InvalidPayloadException('exemption_consecutive es obligatorio y debe ser numérico.');
    }

    $con = $request->mysqli();

    return AmsAnswer::reversed(ContabilizacionLiquidacion::reverse($con, $voucherType, (int) $input['exemption_consecutive'], UsuarioAms::guard($con, $input)));
});
