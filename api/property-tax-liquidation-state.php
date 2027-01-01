<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsFailure;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\PuenteAms\CopiaLiquidacion;

/**
 * TRANSITIONAL MIRROR (see property-tax-liquidations.php). Moves the mirrored
 * liquidation of an AMS invoice between 'S' (open), 'P' (paid) and 'N'
 * (annulled), as the retired v0.1 OldLiquidacion::set_paid() and
 * updateStatusCancel() did.
 *
 * Only for an AMS that sends the copy without its `revision`; the others send
 * the state with it.
 *
 * What each state reaches is in CopiaLiquidacion::mark(). Idempotent, so AMS
 * can retry.
 */
AmsEndpoint::post('property-tax-liquidation-state', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;

    if (! isset($input['consecutive']) || ! is_numeric($input['consecutive'])) {
        throw new InvalidPayloadException('consecutive es obligatorio y debe ser numérico.');
    }

    if (! isset($input['state']) || ! in_array($input['state'], ['S', 'P', 'N'], true)) {
        throw new InvalidPayloadException("state debe ser 'S', 'P' o 'N'.");
    }

    $consecutive = (int) $input['consecutive'];
    $state = $input['state'];
    $con = $request->mysqli();
    $con->begin_transaction();

    if (! (new CopiaLiquidacion($con))->mark($consecutive, $state)) {
        throw new AmsFailure(AmsAnswer::DOCUMENT_MISSING, "No existe la liquidación {$consecutive}.");
    }

    $con->commit();

    return AmsAnswer::done('synced', 'Copia actualizada.', ['consecutive' => $consecutive, 'estado' => $state, 'state' => $state, 'replayed' => false]);
});
