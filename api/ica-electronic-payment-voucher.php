<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';
require __DIR__ . '/../Modelos/Tesoreria/Industria/ContabilidadIcaShared.php';

use Modules\Contabilidad\Comprobante\WriteGuard;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Records an electronic Industria y Comercio payment (eCollect) as an ICA cash
 * receipt ("recibo de caja" tipo 2) against an open liquidation, paying one
 * installment in full. AMS may send the same payment more than once, so the
 * call is idempotent on (`electronic_payment_id`, `id_industria`, `installment`).
 *
 * The amount is never trusted: it must equal the installment recomputed here
 * from the liquidation, and the liquidation must still be open at exactly that
 * installment (checked under a row lock).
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

foreach (['electronic_payment_id', 'id_industria', 'installment', 'amount', 'debit_account'] as $field) {
    if (! isset($input[$field]) || $input[$field] === '' || $input[$field] === []) {
        respond(422, ['error' => "Missing field: {$field}"]);
    }
}

if (! is_numeric($input['amount']) || (float) $input['amount'] <= 0) {
    respond(422, ['error' => 'amount must be a positive number']);
}

foreach (['id_industria', 'installment'] as $field) {
    if (! ctype_digit((string) $input[$field]) || (int) $input[$field] <= 0) {
        respond(422, ['error' => "{$field} must be a positive integer"]);
    }
}

$paymentId = (string) $input['electronic_payment_id'];
$idIndustria = (int) $input['id_industria'];
$cuota = (int) $input['installment'];
$amount = round((float) $input['amount'], 2);
$cuentaDebito = (string) $input['debit_account'];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$linkbd = null;

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');

    // One row per electronic payment/installment already recorded; its primary key is what makes a replay safe.
    $linkbd->query(
        'CREATE TABLE IF NOT EXISTS ams_ica_payment_vouchers (
            electronic_payment_id VARCHAR(26) NOT NULL,
            id_industria INT NOT NULL,
            installment INT NOT NULL,
            id_recibos INT NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (electronic_payment_id, id_industria, installment)
        )'
    );

    $stmt = $linkbd->prepare('SELECT id_recibos FROM ams_ica_payment_vouchers WHERE electronic_payment_id = ? AND id_industria = ? AND installment = ?');
    $stmt->bind_param('sii', $paymentId, $idIndustria, $cuota);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();

    if ($existing) {
        respond(200, ['ok' => true, 'already_processed' => true, 'id_recibos' => (int) $existing['id_recibos']]);
    }

    $linkbd->begin_transaction();

    $cargada = ica_cargar_liquidacion($linkbd, $idIndustria, true);

    if ($cargada === null) {
        $linkbd->rollback();
        respond(409, ['error' => "The ICA liquidation {$idIndustria} is not open."]);
    }

    ['liq' => $liq, 'det' => $det] = $cargada;

    if ((int) $liq['pagos'] + 1 !== $cuota) {
        $linkbd->rollback();
        respond(409, ['error' => "The ICA liquidation {$idIndustria} is at installment " . ((int) $liq['pagos'] + 1) . ", not {$cuota}."]);
    }

    if ($cuota > (int) $liq['ncuotas']) {
        $linkbd->rollback();
        respond(409, ['error' => "The ICA liquidation {$idIndustria} has no installment {$cuota}."]);
    }

    $esperado = ica_valor_cuota($liq);

    if (abs($esperado - $amount) > ICA_TOLERANCIA_REDONDEO) {
        $linkbd->rollback();
        respond(422, ['error' => "The paid amount {$amount} does not match the installment {$esperado}."]);
    }

    $parametros = $linkbd->query('SELECT desindustria, desavisos, desbomberil FROM tesoparametros LIMIT 1')->fetch_assoc() ?: [];
    $vigenciaPago = (int) date('Y');
    $fecha = date('Y-m-d');

    $componentes = ica_calcular_componentes($liq, $det, $parametros);
    $asientos = ica_construir_asientos($linkbd, $liq, $componentes, $cuentaDebito, $amount, $fecha, $vigenciaPago);
    ica_verificar_balance($asientos['lineas']);

    $concepto = sprintf(
        'Pago electronico %s Industria y Comercio %s cuota %d de %d',
        (string) ($input['payment_provider'] ?? 'AMS'),
        (string) $liq['ageliquidado'],
        $cuota,
        (int) $liq['ncuotas']
    );

    // Nobody in AMS makes an electronic payment: the one write that skips the closed period.
    $idRecibo = ica_registrar_recibo_caja($linkbd, $liq, $asientos, $cuota, $concepto, $amount, $cuentaDebito, $fecha, $vigenciaPago, WriteGuard::amsElectronicPayment());

    $stmt = $linkbd->prepare('INSERT INTO ams_ica_payment_vouchers (electronic_payment_id, id_industria, installment, id_recibos, created_at) VALUES (?, ?, ?, ?, NOW())');
    $stmt->bind_param('siii', $paymentId, $idIndustria, $cuota, $idRecibo);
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
} catch (RuntimeException $e) {
    if ($linkbd) {
        $linkbd->rollback();
    }

    // The liquidation cannot be posted automatically (missing chart entries, unreconciled figures).
    respond(422, ['error' => $e->getMessage()]);
} catch (Throwable $e) {
    if ($linkbd) {
        $linkbd->rollback();
    }

    respond(500, ['error' => $e->getMessage()]);
}
