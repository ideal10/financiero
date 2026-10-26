<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Undoes what api/agreement-payment-voucher.php booked for a payment that AMS
 * reversed: the bridge-account comprobante (type 34) and every predial receipt
 * (comprobante type 5, receipt row, budget lines) it created are voided. The
 * comprobantes are marked estado 0, the way the retired flow deactivated them,
 * instead of being offset with new entries.
 *
 * Idempotent: a payment that was never booked, or is already reversed, answers
 * ok without touching anything.
 */
const AGREEMENT_PAYMENT_TIPO_COMP = 34;
const RECIBO_CAJA_TIPO_COMP = 5;

function respond(int $status, array $body)
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input) || ! isset($input['payment_consecutive']) || ! is_numeric($input['payment_consecutive'])) {
    respond(422, ['error' => 'payment_consecutive is required and must be numeric.']);
}

$paymentConsecutive = (int) $input['payment_consecutive'];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$linkbd = null;

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');

    $table = $linkbd->query("SHOW TABLES LIKE 'ams_agreement_payment_vouchers'")->num_rows;

    if ($table === 0) {
        respond(200, ['ok' => true, 'nothing_to_reverse' => true]);
    }

    $stmt = $linkbd->prepare('SELECT id_recibos, reversed_at FROM ams_agreement_payment_vouchers WHERE payment_consecutive = ?');
    $stmt->bind_param('i', $paymentConsecutive);
    $stmt->execute();
    $voucher = $stmt->get_result()->fetch_assoc();

    if (! $voucher) {
        respond(200, ['ok' => true, 'nothing_to_reverse' => true]);
    }

    if ($voucher['reversed_at'] !== null) {
        respond(200, ['ok' => true, 'already_reversed' => true]);
    }

    $recibos = json_decode($voucher['id_recibos'], true) ?: [];

    $linkbd->begin_transaction();

    $voidComprobante = function (int $tipoComp, int $numerotipo) use ($linkbd) {
        $stmt = $linkbd->prepare('UPDATE comprobante_cab SET estado = 0 WHERE tipo_comp = ? AND numerotipo = ?');
        $stmt->bind_param('ii', $tipoComp, $numerotipo);
        $stmt->execute();

        $idComp = "{$tipoComp} {$numerotipo}";
        $stmt = $linkbd->prepare("UPDATE comprobante_det SET estado = '0' WHERE id_comp = ?");
        $stmt->bind_param('s', $idComp);
        $stmt->execute();
    };

    $voidComprobante(AGREEMENT_PAYMENT_TIPO_COMP, $paymentConsecutive);

    foreach ($recibos as $idRecibo) {
        $idRecibo = (int) $idRecibo;

        $stmt = $linkbd->prepare("UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = ?");
        $stmt->bind_param('i', $idRecibo);
        $stmt->execute();

        $stmt = $linkbd->prepare("UPDATE tesoreciboscaja_det SET estado = 'N' WHERE id_recibos = ?");
        $stmt->bind_param('i', $idRecibo);
        $stmt->execute();

        $stmt = $linkbd->prepare('DELETE FROM pptorecibocajappto WHERE idrecibo = ?');
        $stmt->bind_param('i', $idRecibo);
        $stmt->execute();

        $voidComprobante(RECIBO_CAJA_TIPO_COMP, $idRecibo);
    }

    $stmt = $linkbd->prepare('UPDATE ams_agreement_payment_vouchers SET reversed_at = NOW() WHERE payment_consecutive = ?');
    $stmt->bind_param('i', $paymentConsecutive);
    $stmt->execute();

    $linkbd->commit();

    respond(200, ['ok' => true, 'already_reversed' => false, 'id_recibos' => $recibos]);
} catch (Throwable $e) {
    if ($linkbd) {
        $linkbd->rollback();
    }

    respond(500, ['error' => $e->getMessage()]);
}
