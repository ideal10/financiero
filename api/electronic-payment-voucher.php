<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';
require __DIR__ . '/../Modelos/Tesoreria/Predial/ContabilidadPredialShared.php';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Records an electronic property-tax payment (eCollect / Wompi) in Financiero's
 * accounting as a predial cash receipt. AMS sends everything needed (the payment
 * has no matching Financiero liquidation) and may send the same payment more
 * than once, so the call is idempotent on `electronic_payment_id`.
 */
function respond(int $status, array $body)
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input)) {
    respond(422, ['error' => 'The request body must be a JSON object.']);
}

foreach (['electronic_payment_id', 'payable_type', 'payable_consecutive', 'cadastral_code', 'payer_identification', 'amount', 'debit_account', 'assessments'] as $field) {
    if (! isset($input[$field]) || $input[$field] === '' || $input[$field] === []) {
        respond(422, ['error' => "Missing field: {$field}"]);
    }
}

if (! is_numeric($input['amount']) || (float) $input['amount'] <= 0) {
    respond(422, ['error' => 'amount must be a positive number']);
}

if (! is_numeric($input['payable_consecutive'])) {
    respond(422, ['error' => 'payable_consecutive must be numeric']);
}

foreach ($input['assessments'] as $assessment) {
    if (! isset($assessment['fiscal_year'], $assessment['details']) || ! is_array($assessment['details']) || $assessment['details'] === []) {
        respond(422, ['error' => 'Every assessment needs fiscal_year and a non-empty details list.']);
    }

    foreach ($assessment['details'] as $detail) {
        foreach (['type', 'net_value', 'incentive_discount', 'interest', 'interest_discount', 'total'] as $field) {
            if (! array_key_exists($field, $detail) || ($field !== 'type' && ! is_numeric($detail[$field]))) {
                respond(422, ['error' => "Every detail needs a valid {$field}."]);
            }
        }
    }
}

$amount = round((float) $input['amount'], 2);
$cargoAdministrativo = round((float) ($input['administrative_charge'] ?? 0), 2);

if ($cargoAdministrativo < 0) {
    respond(422, ['error' => 'administrative_charge cannot be negative']);
}

try {
    $vigencias = predial_resumen_por_vigencia($input['assessments']);
} catch (InvalidArgumentException $e) {
    respond(422, ['error' => $e->getMessage()]);
}

$liquidado = round(array_sum(array_column($vigencias, 'total_liquidacion')), 2);

if (round($liquidado + $cargoAdministrativo, 2) !== $amount) {
    respond(422, ['error' => "The assessment details ({$liquidado}) plus the administrative charge ({$cargoAdministrativo}) do not add up to the paid amount {$amount}."]);
}

// The predial chart has no income concept for the receipt fee (recibo_caja), so it
// never gets a comprobante_det line of its own. This matches the retired abono flow's
// own PredialTransactionContabilidad: recibo_caja was folded into Liquidacion's
// total_liquidacion and collected as part of the cash receipt, but was never carried
// into tesoliquidapredial_det or booked against any account. $amount below (passed as
// the receipt total) already includes $cargoAdministrativo, same as the old flow.

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$linkbd = null;

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');

    // One row per electronic payment already recorded; its primary key is what makes a replay safe.
    $linkbd->query(
        'CREATE TABLE IF NOT EXISTS ams_electronic_payment_vouchers (
            electronic_payment_id VARCHAR(26) NOT NULL PRIMARY KEY,
            id_recibos INT NOT NULL,
            created_at DATETIME NOT NULL
        )'
    );

    $paymentId = (string) $input['electronic_payment_id'];

    $stmt = $linkbd->prepare('SELECT id_recibos FROM ams_electronic_payment_vouchers WHERE electronic_payment_id = ?');
    $stmt->bind_param('s', $paymentId);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();

    if ($existing) {
        respond(200, ['ok' => true, 'already_processed' => true, 'id_recibos' => (int) $existing['id_recibos']]);
    }

    $vigenciaActual = (int) date('Y');
    $parametros = $linkbd->query('SELECT cobro_ambiental FROM tesoparametros LIMIT 1')->fetch_assoc() ?: [];

    $asientos = predial_construir_asientos(
        $linkbd,
        (string) $input['cadastral_code'],
        $vigencias,
        $parametros,
        (string) $input['debit_account'],
        $vigenciaActual
    );
    predial_verificar_balance($asientos['lineas']);

    $concepto = sprintf(
        'Pago electronico %s %s %d',
        (string) ($input['payment_provider'] ?? 'AMS'),
        (string) $input['payable_type'],
        (int) $input['payable_consecutive']
    );

    $linkbd->begin_transaction();

    $idRecibo = predial_registrar_recibo_caja(
        $linkbd,
        $asientos,
        $concepto,
        $amount,
        (string) $input['payer_identification'],
        (string) $input['debit_account'],
        (int) $input['payable_consecutive'],
        $vigenciaActual
    );

    $stmt = $linkbd->prepare('INSERT INTO ams_electronic_payment_vouchers (electronic_payment_id, id_recibos, created_at) VALUES (?, ?, NOW())');
    $stmt->bind_param('si', $paymentId, $idRecibo);
    $stmt->execute();

    $linkbd->commit();

    respond(200, ['ok' => true, 'already_processed' => false, 'id_recibos' => $idRecibo]);
} catch (mysqli_sql_exception $e) {
    if ($linkbd) {
        $linkbd->rollback();
    }

    // Two requests for the same payment raced; the other one recorded it.
    if ($e->getCode() === 1062) {
        respond(200, ['ok' => true, 'already_processed' => true]);
    }

    respond(500, ['error' => 'Database error: ' . $e->getMessage()]);
} catch (Throwable $e) {
    if ($linkbd) {
        $linkbd->rollback();
    }

    respond(500, ['error' => $e->getMessage()]);
}
