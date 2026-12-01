<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use App\Http\JsonResponse;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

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
$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input) || ! isset($input['consecutive']) || ! is_numeric($input['consecutive'])) {
    JsonResponse::send(422, ['error' => 'consecutive is required and must be numeric.']);
}

if (! isset($input['state']) || ! in_array($input['state'], ['S', 'P', 'N'], true)) {
    JsonResponse::send(422, ['error' => "state must be one of 'S', 'P', 'N'."]);
}

$consecutive = (int) $input['consecutive'];
$state = $input['state'];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$con = null;

try {
    $con = conectar_v7();
    $con->set_charset('utf8');
    $con->begin_transaction();

    $stmt = $con->prepare('SELECT codigocatastral, estado FROM tesoliquidapredial WHERE idpredial = ? FOR UPDATE');
    $stmt->bind_param('i', $consecutive);
    $stmt->execute();
    $liquidation = $stmt->get_result()->fetch_assoc();

    if (! $liquidation) {
        $con->rollback();
        JsonResponse::send(404, ['error' => "No liquidation {$consecutive}."]);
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

    JsonResponse::send(200, ['ok' => true, 'consecutive' => $consecutive, 'estado' => $state]);
} catch (Throwable $e) {
    if ($con) {
        $con->rollback();
    }

    JsonResponse::send(500, ['error' => $e->getMessage()]);
}
