<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';
require __DIR__ . '/../Modelos/Tesoreria/Predial/ContabilidadPredialShared.php';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Books an AMS agreement payment ("abono") in Financiero's accounting with the
 * two stages the retired abono flow used:
 *
 *   1. the money collected goes into the bridge account (comprobante type 34):
 *      debit bank/cash, credit `tesoparametros.cuentapuente`;
 *   2. every fiscal year the payment brought to fully covered gets one predial
 *      cash receipt (comprobante type 5) whose entries settle against the bridge
 *      account instead of the bank.
 *
 * AMS decides which years are settled and sends their amounts, so nothing here
 * recomputes a liquidation. The call is idempotent on `payment_consecutive`.
 * The receipt is dated when it is booked (predial_registrar_recibo_caja uses
 * NOW()), exactly as for electronic payments.
 */
const AGREEMENT_PAYMENT_TIPO_COMP = 34;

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

foreach (['payment_consecutive', 'agreement_consecutive', 'cadastral_code', 'payer_identification', 'amount', 'paid_on', 'concept', 'payment_method'] as $field) {
    if (! isset($input[$field]) || $input[$field] === '') {
        respond(422, ['error' => "Missing field: {$field}"]);
    }
}

if (! is_numeric($input['payment_consecutive']) || ! is_numeric($input['agreement_consecutive'])) {
    respond(422, ['error' => 'payment_consecutive and agreement_consecutive must be numeric']);
}

if (! is_numeric($input['amount']) || (float) $input['amount'] <= 0) {
    respond(422, ['error' => 'amount must be a positive number']);
}

if (! in_array($input['payment_method'], ['bank', 'cash'], true)) {
    respond(422, ['error' => 'payment_method must be bank or cash']);
}

if ($input['payment_method'] === 'bank' && empty($input['debit_account'])) {
    respond(422, ['error' => 'Missing field: debit_account']);
}

$paidOn = DateTime::createFromFormat('Y-m-d', (string) $input['paid_on']);

if (! $paidOn || $paidOn->format('Y-m-d') !== $input['paid_on']) {
    respond(422, ['error' => 'paid_on must be a Y-m-d date']);
}

$settledAssessments = $input['settled_assessments'] ?? [];

if (! is_array($settledAssessments)) {
    respond(422, ['error' => 'settled_assessments must be a list']);
}

foreach ($settledAssessments as $assessment) {
    if (! isset($assessment['fiscal_year'], $assessment['details']) || ! is_array($assessment['details']) || $assessment['details'] === []) {
        respond(422, ['error' => 'Every settled assessment needs fiscal_year and a non-empty details list.']);
    }

    foreach ($assessment['details'] as $detail) {
        foreach (['type', 'net_value', 'incentive_discount', 'interest', 'interest_discount', 'total'] as $field) {
            if (! array_key_exists($field, $detail) || ($field !== 'type' && ! is_numeric($detail[$field]))) {
                respond(422, ['error' => "Every detail needs a valid {$field}."]);
            }
        }
    }
}

try {
    $vigencias = predial_resumen_por_vigencia($settledAssessments);
} catch (InvalidArgumentException $e) {
    respond(422, ['error' => $e->getMessage()]);
}

$amount = round((float) $input['amount'], 2);
$paymentConsecutive = (int) $input['payment_consecutive'];
$tercero = (string) $input['payer_identification'];
$concepto = (string) $input['concept'];
$fecha = $paidOn->format('Y-m-d');
$vigenciaActual = (int) date('Y');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$linkbd = null;

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');

    // One row per payment already booked; its primary key is what makes a replay safe.
    $linkbd->query(
        'CREATE TABLE IF NOT EXISTS ams_agreement_payment_vouchers (
            payment_consecutive INT NOT NULL PRIMARY KEY,
            id_recibos VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL,
            reversed_at DATETIME NULL
        )'
    );

    $stmt = $linkbd->prepare('SELECT id_recibos FROM ams_agreement_payment_vouchers WHERE payment_consecutive = ?');
    $stmt->bind_param('i', $paymentConsecutive);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();

    if ($existing) {
        respond(200, ['ok' => true, 'already_processed' => true, 'id_recibos' => json_decode($existing['id_recibos'], true) ?: []]);
    }

    $parametros = $linkbd->query('SELECT cuentapuente, cuentacaja, cobro_ambiental FROM tesoparametros LIMIT 1')->fetch_assoc() ?: [];
    $cuentaPuente = (string) ($parametros['cuentapuente'] ?? '');
    $cuentaDebito = $input['payment_method'] === 'bank' ? (string) $input['debit_account'] : (string) ($parametros['cuentacaja'] ?? '');

    if ($cuentaPuente === '' || $cuentaDebito === '') {
        respond(422, ['error' => 'tesoparametros has no bridge (cuentapuente) or cash (cuentacaja) account configured.']);
    }

    $recibos = [];
    $asientos = null;
    $totalLiquidado = 0.0;

    if ($vigencias !== []) {
        $totalLiquidado = round(array_sum(array_column($vigencias, 'total_liquidacion')), 2);
        $asientos = predial_construir_asientos(
            $linkbd,
            (string) $input['cadastral_code'],
            $vigencias,
            $parametros,
            $cuentaPuente,
            $vigenciaActual
        );
        predial_verificar_balance($asientos['lineas']);
    }

    $linkbd->begin_transaction();

    // Stage 1: the collected money enters the bridge account.
    $tipoComp = AGREEMENT_PAYMENT_TIPO_COMP;
    $stmt = $linkbd->prepare(
        'INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado)
         VALUES (?, ?, ?, ?, ?, ?, ?, 0, 1)'
    );
    $stmt->bind_param('iissddd', $paymentConsecutive, $tipoComp, $fecha, $concepto, $amount, $amount, $amount);
    $stmt->execute();

    $idComp = "{$tipoComp} {$paymentConsecutive}";
    $centroCosto = PREDIAL_CENTRO_COSTO;
    $stmt = $linkbd->prepare(
        "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo)
         VALUES (?, ?, ?, ?, ?, ?, ?, '1', ?, ?, ?)"
    );
    $vigenciaPago = (int) $paidOn->format('Y');
    $cero = 0.0;

    foreach ([[$cuentaDebito, $amount, $cero], [$cuentaPuente, $cero, $amount]] as [$cuenta, $debito, $credito]) {
        $stmt->bind_param('sssssddiii', $idComp, $cuenta, $tercero, $centroCosto, $concepto, $debito, $credito, $vigenciaPago, $tipoComp, $paymentConsecutive);
        $stmt->execute();
    }

    // Stage 2: one predial receipt for the fiscal years this payment settled.
    if ($asientos !== null) {
        $recibos[] = predial_registrar_recibo_caja(
            $linkbd,
            $asientos,
            $concepto,
            $totalLiquidado,
            $tercero,
            $cuentaDebito,
            $paymentConsecutive,
            $vigenciaActual
        );
    }

    $idRecibos = json_encode($recibos);
    $stmt = $linkbd->prepare('INSERT INTO ams_agreement_payment_vouchers (payment_consecutive, id_recibos, created_at) VALUES (?, ?, NOW())');
    $stmt->bind_param('is', $paymentConsecutive, $idRecibos);
    $stmt->execute();

    $linkbd->commit();

    respond(200, ['ok' => true, 'already_processed' => false, 'id_recibos' => $recibos]);
} catch (mysqli_sql_exception $e) {
    if ($linkbd) {
        $linkbd->rollback();
    }

    // Two requests for the same payment raced; the other one booked it.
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
