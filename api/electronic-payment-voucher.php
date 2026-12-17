<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Http\JsonResponse;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Records an electronic property-tax payment (eCollect / Wompi) in Financiero's
 * accounting as a property tax cash receipt. AMS sends everything needed (the payment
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
    ContabilizacionReciboCaja::validateAssessments($input['assessments']);
} catch (InvalidPayloadException $e) {
    JsonResponse::send(422, ['error' => $e->getMessage()]);
}

$amount = round((float) $input['amount'], 2);
$administrativeCharge = round((float) ($input['administrative_charge'] ?? 0), 2);

if ($administrativeCharge < 0) {
    JsonResponse::send(422, ['error' => 'administrative_charge cannot be negative']);
}

try {
    $years = ContabilizacionReciboCaja::summarizeAssessments($input['assessments']);
} catch (InvalidArgumentException $e) {
    JsonResponse::send(422, ['error' => $e->getMessage()]);
}

$assessedTotal = round(array_sum(array_column($years, 'total')), 2);

if (round($assessedTotal + $administrativeCharge, 2) !== $amount) {
    JsonResponse::send(422, ['error' => "The assessment details ({$assessedTotal}) plus the administrative charge ({$administrativeCharge}) do not add up to the paid amount {$amount}."]);
}

// The receipt fee rides on the latest fiscal year, inside that year's total, the way AMS
// mirrors it for the cash desk. It is booked on concept 35 where the tenant configures
// it (see ContabilizacionReciboCaja::fiscalYearEntries()); elsewhere it stays part of the receipt total
// without a line of its own, as AMS v0.1 left it.
$years = ContabilizacionReciboCaja::assignAdministrativeCharge($years, $administrativeCharge);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$con = null;

try {
    $con = conectar_v7();
    $con->set_charset('utf8');

    // One row per electronic payment already recorded; its primary key is what makes a replay safe.
    $con->query(
        'CREATE TABLE IF NOT EXISTS ams_electronic_payment_vouchers (
            electronic_payment_id VARCHAR(26) NOT NULL PRIMARY KEY,
            id_recibos INT NOT NULL,
            created_at DATETIME NOT NULL
        )'
    );

    $paymentId = (string) $input['electronic_payment_id'];

    $stmt = $con->prepare('SELECT id_recibos FROM ams_electronic_payment_vouchers WHERE electronic_payment_id = ?');
    $stmt->bind_param('s', $paymentId);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();

    if ($existing) {
        JsonResponse::send(200, ['ok' => true, 'already_processed' => true, 'id_recibos' => (int) $existing['id_recibos']]);
    }

    $currentYear = (int) date('Y');

    $entries = ContabilizacionReciboCaja::buildEntries(
        $con,
        (string) $input['cadastral_code'],
        $years,
        (string) $input['debit_account'],
        $currentYear
    );
    ContabilizacionReciboCaja::assertBalanced($entries['lines']);

    $concept = sprintf(
        'Pago electronico %s %s %d',
        (string) ($input['payment_provider'] ?? 'AMS'),
        (string) $input['payable_type'],
        (int) $input['payable_consecutive']
    );

    $con->begin_transaction();

    $receiptId = ContabilizacionReciboCaja::recordReceipt(
        $con,
        $entries,
        $concept,
        $amount,
        (string) $input['payer_identification'],
        (string) $input['debit_account'],
        (int) $input['payable_consecutive'],
        $currentYear,
        // Nobody in AMS makes an electronic payment: the one write that skips the closed period.
        WriteGuard::amsElectronicPayment()
    );

    $stmt = $con->prepare('INSERT INTO ams_electronic_payment_vouchers (electronic_payment_id, id_recibos, created_at) VALUES (?, ?, NOW())');
    $stmt->bind_param('si', $paymentId, $receiptId);
    $stmt->execute();

    $con->commit();

    JsonResponse::send(200, ['ok' => true, 'already_processed' => false, 'id_recibos' => $receiptId]);
} catch (mysqli_sql_exception $e) {
    if ($con) {
        $con->rollback();
    }

    // Two requests for the same payment raced; the other one recorded it.
    if ($e->getCode() === 1062) {
        JsonResponse::send(200, ['ok' => true, 'already_processed' => true]);
    }

    JsonResponse::send(500, ['error' => 'Database error: ' . $e->getMessage()]);
} catch (Throwable $e) {
    if ($con) {
        $con->rollback();
    }

    JsonResponse::send(500, ['error' => $e->getMessage()]);
}
