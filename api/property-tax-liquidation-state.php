<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsFailure;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

/**
 * TRANSITIONAL MIRROR (see property-tax-liquidations.php). Moves the mirrored
 * liquidation of an AMS invoice between 'S' (open), 'P' (paid) and 'N'
 * (annulled), as the retired v0.1 OldLiquidacion::set_paid() and
 * updateStatusCancel() did.
 *
 * Paid only flips the header and the property year's `tesoprediosavaluos.pago` flag, like the cash desk
 * (teso-recibocaja.php); open and annulled also reach the detail rows.
 * Idempotent, so AMS can retry.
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

    $stmt = $con->prepare('SELECT codigocatastral, estado FROM tesoliquidapredial WHERE idpredial = ? FOR UPDATE');
    $stmt->bind_param('i', $consecutive);
    $stmt->execute();
    $liquidation = $stmt->get_result()->fetch_assoc();

    if (! $liquidation) {
        throw new AmsFailure(AmsAnswer::DOCUMENT_MISSING, "No existe la liquidación {$consecutive}.");
    }

    $statements = ['UPDATE tesoliquidapredial SET estado = ? WHERE idpredial = ?'];

    if ($state !== 'P') {
        $statements[] = 'UPDATE tesoliquidapredial_det SET estado = ? WHERE idpredial = ?';
        $statements[] = 'UPDATE tesoliquidapredial_desc SET estado = ? WHERE id_predial = ?';
    }

    foreach ($statements as $sql) {
        $stmt = $con->prepare($sql);
        $stmt->bind_param('si', $state, $consecutive);
        $stmt->execute();
    }

    // Only a change into or out of 'P' touches the property year's paid flag.
    if (($state === 'P') !== ($liquidation['estado'] === 'P')) {
        $paidFlag = $state === 'P' ? 'S' : 'N';

        $stmt = $con->prepare(
            'UPDATE tesoprediosavaluos SET pago = ?
             WHERE codigocatastral = ? AND vigencia IN (SELECT vigliquidada FROM tesoliquidapredial_det WHERE idpredial = ?)'
        );
        $stmt->bind_param('ssi', $paidFlag, $liquidation['codigocatastral'], $consecutive);
        $stmt->execute();
    }

    $con->commit();

    return AmsAnswer::done('synced', 'Copia actualizada.', ['consecutive' => $consecutive, 'estado' => $state, 'state' => $state, 'replayed' => false]);
});
