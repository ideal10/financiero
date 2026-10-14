<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * TRANSITIONAL MIRROR (see property-tax-liquidations.php). Moves the mirrored
 * liquidation of an AMS invoice between 'S' (open), 'P' (paid) and 'N'
 * (annulled), as the retired v0.1 OldLiquidacion::set_paid() and
 * updateStatusCancel() did.
 *
 * Paid only flips the header and the predio's `pago` flag, like the cash desk
 * (teso-recibocaja.php); open and annulled also reach the detail rows.
 * Idempotent, so AMS can retry.
 */
function respond(int $status, array $body)
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input) || ! isset($input['consecutive']) || ! is_numeric($input['consecutive'])) {
    respond(422, ['error' => 'consecutive is required and must be numeric.']);
}

if (! isset($input['state']) || ! in_array($input['state'], ['S', 'P', 'N'], true)) {
    respond(422, ['error' => "state must be one of 'S', 'P', 'N'."]);
}

$idPredial = (int) $input['consecutive'];
$state = $input['state'];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$linkbd = null;

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');
    $linkbd->begin_transaction();

    $stmt = $linkbd->prepare('SELECT codigocatastral, estado FROM tesoliquidapredial WHERE idpredial = ? FOR UPDATE');
    $stmt->bind_param('i', $idPredial);
    $stmt->execute();
    $liquidation = $stmt->get_result()->fetch_assoc();

    if (! $liquidation) {
        $linkbd->rollback();
        respond(404, ['error' => "No liquidation {$idPredial}."]);
    }

    $statements = ['UPDATE tesoliquidapredial SET estado = ? WHERE idpredial = ?'];

    if ($state !== 'P') {
        $statements[] = 'UPDATE tesoliquidapredial_det SET estado = ? WHERE idpredial = ?';
        $statements[] = 'UPDATE tesoliquidapredial_desc SET estado = ? WHERE id_predial = ?';
    }

    foreach ($statements as $sql) {
        $stmt = $linkbd->prepare($sql);
        $stmt->bind_param('si', $state, $idPredial);
        $stmt->execute();
    }

    // Only a change into or out of 'P' touches the predio's paid flag.
    if (($state === 'P') !== ($liquidation['estado'] === 'P')) {
        $pago = $state === 'P' ? 'S' : 'N';

        $stmt = $linkbd->prepare(
            'UPDATE tesoprediosavaluos SET pago = ?
             WHERE codigocatastral = ? AND vigencia IN (SELECT vigliquidada FROM tesoliquidapredial_det WHERE idpredial = ?)'
        );
        $stmt->bind_param('ssi', $pago, $liquidation['codigocatastral'], $idPredial);
        $stmt->execute();
    }

    $linkbd->commit();

    respond(200, ['ok' => true, 'idpredial' => $idPredial, 'estado' => $state]);
} catch (Throwable $e) {
    if ($linkbd) {
        $linkbd->rollback();
    }

    respond(500, ['error' => $e->getMessage()]);
}
