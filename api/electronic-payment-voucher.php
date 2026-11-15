<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use App\Http\JsonResponse;
use App\Treasury\PropertyTax\Accounting\CashReceiptAccounting;
use App\Treasury\PropertyTax\Accounting\InvalidPayloadException;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Records an electronic property-tax payment (eCollect / Wompi) in Financiero's
 * accounting as a predial cash receipt. AMS sends everything needed (the payment
 * has no matching Financiero liquidation) and may send the same payment more
 * than once, so the call is idempotent on `electronic_payment_id`.
 */
$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input)) {
    JsonResponse::send(422, ['error' => 'The request body must be a JSON object.']);
}

foreach (['electronic_payment_id', 'payable_type', 'payable_consecutive', 'cadastral_code', 'payer_identification', 'amount', 'debit_account', 'assessments'] as $field) {
    if (! isset($input[$field]) || $input[$field] === '' || $input[$field] === []) {
        JsonResponse::send(422, ['error' => "Missing field: {$field}"]);
    }
}

if (! is_numeric($input['amount']) || (float) $input['amount'] <= 0) {
    JsonResponse::send(422, ['error' => 'amount must be a positive number']);
}

if (! is_numeric($input['payable_consecutive'])) {
    JsonResponse::send(422, ['error' => 'payable_consecutive must be numeric']);
}

try {
    CashReceiptAccounting::validateAssessments($input['assessments']);
} catch (InvalidPayloadException $e) {
    JsonResponse::send(422, ['error' => $e->getMessage()]);
}

$amount = round((float) $input['amount'], 2);
$cargoAdministrativo = round((float) ($input['administrative_charge'] ?? 0), 2);

if ($cargoAdministrativo < 0) {
    JsonResponse::send(422, ['error' => 'administrative_charge cannot be negative']);
}

try {
    $vigencias = CashReceiptAccounting::summarizeAssessments($input['assessments']);
} catch (InvalidArgumentException $e) {
    JsonResponse::send(422, ['error' => $e->getMessage()]);
}

$liquidado = round(array_sum(array_column($vigencias, 'total_liquidacion')), 2);

if (round($liquidado + $cargoAdministrativo, 2) !== $amount) {
    JsonResponse::send(422, ['error' => "The assessment details ({$liquidado}) plus the administrative charge ({$cargoAdministrativo}) do not add up to the paid amount {$amount}."]);
}

// The receipt fee rides on the latest fiscal year, inside that year's total, the way AMS
// mirrors it for the cash desk. It is booked on concept 35 where the tenant configures
// it (see CashReceiptAccounting::fiscalYearEntries()); elsewhere it stays part of the receipt total
// without a line of its own, as AMS v0.1 left it.
$vigencias = CashReceiptAccounting::assignAdministrativeCharge($vigencias, $cargoAdministrativo);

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
        JsonResponse::send(200, ['ok' => true, 'already_processed' => true, 'id_recibos' => (int) $existing['id_recibos']]);
    }

    $vigenciaActual = (int) date('Y');

    $asientos = CashReceiptAccounting::buildEntries(
        $linkbd,
        (string) $input['cadastral_code'],
        $vigencias,
        (string) $input['debit_account'],
        $vigenciaActual
    );
    CashReceiptAccounting::assertBalanced($asientos['lineas']);

    $concepto = sprintf(
        'Pago electronico %s %s %d',
        (string) ($input['payment_provider'] ?? 'AMS'),
        (string) $input['payable_type'],
        (int) $input['payable_consecutive']
    );

    $linkbd->begin_transaction();

    $idRecibo = CashReceiptAccounting::recordReceipt(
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

    JsonResponse::send(200, ['ok' => true, 'already_processed' => false, 'id_recibos' => $idRecibo]);
} catch (mysqli_sql_exception $e) {
    if ($linkbd) {
        $linkbd->rollback();
    }

    // Two requests for the same payment raced; the other one recorded it.
    if ($e->getCode() === 1062) {
        JsonResponse::send(200, ['ok' => true, 'already_processed' => true]);
    }

    JsonResponse::send(500, ['error' => 'Database error: ' . $e->getMessage()]);
} catch (Throwable $e) {
    if ($linkbd) {
        $linkbd->rollback();
    }

    JsonResponse::send(500, ['error' => $e->getMessage()]);
}
