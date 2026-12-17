<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Http\JsonResponse;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AbonoAcuerdoService;
use Modules\Tesoreria\ParametrosContables;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Books an AMS agreement payment ("abono") in Financiero's accounting with the
 * two stages the retired abono flow used:
 *
 *   1. the money collected goes into the bridge account (comprobante type 34):
 *      debit bank/cash, credit `tesoparametros.cuentapuente`;
 *   2. every fiscal year the payment brought to fully covered gets one property tax
 *      cash receipt (comprobante type 5) whose entries settle against the bridge
 *      account instead of the bank.
 *
 * AMS decides which years are settled and sends their amounts, so nothing here
 * recomputes a liquidation. The call is idempotent on `payment_consecutive`.
 * The receipt is dated when it is booked (ContabilizacionReciboCaja::recordReceipt()
 * uses today), exactly as for electronic payments.
 *
 * Both vouchers go through ComprobanteStore: they must balance, and the AMS user
 * who registered the payment (`user_document`, see UsuarioAms) must have both
 * dates open in financiero.
 */
$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input)) {
    JsonResponse::send(422, ['error' => 'The request body must be a JSON object.']);
}

foreach (['payment_consecutive', 'agreement_consecutive', 'cadastral_code', 'payer_identification', 'amount', 'paid_on', 'concept', 'payment_method'] as $field) {
    if (! isset($input[$field]) || $input[$field] === '') {
        JsonResponse::send(422, ['error' => "Missing field: {$field}"]);
    }
}

if (! is_numeric($input['payment_consecutive']) || ! is_numeric($input['agreement_consecutive'])) {
    JsonResponse::send(422, ['error' => 'payment_consecutive and agreement_consecutive must be numeric']);
}

if (! is_numeric($input['amount']) || (float) $input['amount'] <= 0) {
    JsonResponse::send(422, ['error' => 'amount must be a positive number']);
}

if (! in_array($input['payment_method'], ['bank', 'cash'], true)) {
    JsonResponse::send(422, ['error' => 'payment_method must be bank or cash']);
}

if ($input['payment_method'] === 'bank' && empty($input['debit_account'])) {
    JsonResponse::send(422, ['error' => 'Missing field: debit_account']);
}

try {
    $userDocument = UsuarioAms::document($input);
} catch (InvalidPayloadException $e) {
    JsonResponse::send(422, ['error' => $e->getMessage()]);
}

$paidOn = DateTime::createFromFormat('Y-m-d', (string) $input['paid_on']);

if (! $paidOn || $paidOn->format('Y-m-d') !== $input['paid_on']) {
    JsonResponse::send(422, ['error' => 'paid_on must be a Y-m-d date']);
}

$settledAssessments = $input['settled_assessments'] ?? [];

if (! is_array($settledAssessments)) {
    JsonResponse::send(422, ['error' => 'settled_assessments must be a list']);
}

try {
    ContabilizacionReciboCaja::validateAssessments($settledAssessments, 'settled assessment');
} catch (InvalidPayloadException $e) {
    JsonResponse::send(422, ['error' => $e->getMessage()]);
}

try {
    $years = ContabilizacionReciboCaja::summarizeAssessments($settledAssessments);
} catch (InvalidArgumentException $e) {
    JsonResponse::send(422, ['error' => $e->getMessage()]);
}

$amount = round((float) $input['amount'], 2);
$paymentConsecutive = (int) $input['payment_consecutive'];
$payerIdentification = (string) $input['payer_identification'];
$concept = (string) $input['concept'];
$paidOnDate = $paidOn->format('Y-m-d');
$currentYear = (int) date('Y');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$con = null;

try {
    $con = conectar_v7();
    $con->set_charset('utf8');

    // One row per payment already booked; its primary key is what makes a replay safe.
    $con->query(
        'CREATE TABLE IF NOT EXISTS ams_agreement_payment_vouchers (
            payment_consecutive INT NOT NULL PRIMARY KEY,
            id_recibos VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL,
            reversed_at DATETIME NULL
        )'
    );

    $stmt = $con->prepare('SELECT id_recibos FROM ams_agreement_payment_vouchers WHERE payment_consecutive = ?');
    $stmt->bind_param('i', $paymentConsecutive);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();

    if ($existing) {
        JsonResponse::send(200, ['ok' => true, 'already_processed' => true, 'id_recibos' => json_decode($existing['id_recibos'], true) ?: []]);
    }

    $parameters = ParametrosContables::load($con);
    $bridgeAccount = $parameters->bridgeAccount;
    $debitAccount = $input['payment_method'] === 'bank' ? (string) $input['debit_account'] : $parameters->cashAccount;

    if ($bridgeAccount === '' || $debitAccount === '') {
        JsonResponse::send(422, ['error' => 'tesoparametros has no bridge (cuentapuente) or cash (cuentacaja) account configured.']);
    }

    $receiptIds = [];
    $entries = null;
    $settledTotal = 0.0;

    if ($years !== []) {
        $settledTotal = round(array_sum(array_column($years, 'total')), 2);
        $entries = ContabilizacionReciboCaja::buildEntries(
            $con,
            (string) $input['cadastral_code'],
            $years,
            $bridgeAccount,
            $currentYear
        );
        ContabilizacionReciboCaja::assertBalanced($entries['lines']);
    }

    $guard = WriteGuard::forUser(new PeriodoCerrado($con), $userDocument);

    $con->begin_transaction();

    // Stage 1: the collected money enters the bridge account. The bridge line
    // used to be written with an undefined credit, so the voucher never balanced.
    (new ComprobanteStore($con))->create(
        AbonoAcuerdoService::VOUCHER_TYPE,
        $paymentConsecutive,
        $paidOnDate,
        $concept,
        [
            ComprobanteLine::of($debitAccount, $payerIdentification, ContabilizacionReciboCaja::COST_CENTER, $concept, $amount, 0.0),
            ComprobanteLine::of($bridgeAccount, $payerIdentification, ContabilizacionReciboCaja::COST_CENTER, $concept, 0.0, $amount),
        ],
        CabeceraTotals::Full,
        $guard
    );

    // Stage 2: one property tax receipt for the fiscal years this payment settled.
    if ($entries !== null) {
        $receiptIds[] = ContabilizacionReciboCaja::recordReceipt(
            $con,
            $entries,
            $concept,
            $settledTotal,
            $payerIdentification,
            $debitAccount,
            $paymentConsecutive,
            $currentYear,
            $guard
        );
    }

    $receiptIdsJson = json_encode($receiptIds);
    $stmt = $con->prepare('INSERT INTO ams_agreement_payment_vouchers (payment_consecutive, id_recibos, created_at) VALUES (?, ?, NOW())');
    $stmt->bind_param('is', $paymentConsecutive, $receiptIdsJson);
    $stmt->execute();

    $con->commit();

    JsonResponse::send(200, ['ok' => true, 'already_processed' => false, 'id_recibos' => $receiptIds]);
} catch (mysqli_sql_exception $e) {
    if ($con) {
        $con->rollback();
    }

    // Two requests for the same payment raced; the other one booked it.
    if ($e->getCode() === 1062) {
        JsonResponse::send(200, ['ok' => true, 'already_processed' => true]);
    }

    JsonResponse::send(500, ['error' => 'Database error: ' . $e->getMessage()]);
} catch (InvalidComprobanteWrite $e) {
    if ($con) {
        $con->rollback();
    }

    JsonResponse::send(422, ['error' => $e->getMessage()]);
} catch (Throwable $e) {
    if ($con) {
        $con->rollback();
    }

    JsonResponse::send(500, ['error' => $e->getMessage()]);
}
