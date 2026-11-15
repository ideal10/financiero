<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use App\Http\JsonResponse;
use App\Treasury\PropertyTax\Accounting\CashReceiptAccounting;
use App\Treasury\PropertyTax\Agreements\AbonoService;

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
$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input) || ! isset($input['payment_consecutive']) || ! is_numeric($input['payment_consecutive'])) {
    JsonResponse::send(422, ['error' => 'payment_consecutive is required and must be numeric.']);
}

$paymentConsecutive = (int) $input['payment_consecutive'];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$linkbd = null;

try {
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');

    $table = $linkbd->query("SHOW TABLES LIKE 'ams_agreement_payment_vouchers'")->num_rows;

    if ($table === 0) {
        JsonResponse::send(200, ['ok' => true, 'nothing_to_reverse' => true]);
    }

    $stmt = $linkbd->prepare('SELECT id_recibos, reversed_at FROM ams_agreement_payment_vouchers WHERE payment_consecutive = ?');
    $stmt->bind_param('i', $paymentConsecutive);
    $stmt->execute();
    $voucher = $stmt->get_result()->fetch_assoc();

    if (! $voucher) {
        JsonResponse::send(200, ['ok' => true, 'nothing_to_reverse' => true]);
    }

    if ($voucher['reversed_at'] !== null) {
        JsonResponse::send(200, ['ok' => true, 'already_reversed' => true]);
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

    $voidComprobante(AbonoService::VOUCHER_TYPE, $paymentConsecutive);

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

        $voidComprobante(CashReceiptAccounting::VOUCHER_TYPE, $idRecibo);
    }

    $stmt = $linkbd->prepare('UPDATE ams_agreement_payment_vouchers SET reversed_at = NOW() WHERE payment_consecutive = ?');
    $stmt->bind_param('i', $paymentConsecutive);
    $stmt->execute();

    $linkbd->commit();

    JsonResponse::send(200, ['ok' => true, 'already_reversed' => false, 'id_recibos' => $recibos]);
} catch (Throwable $e) {
    if ($linkbd) {
        $linkbd->rollback();
    }

    JsonResponse::send(500, ['error' => $e->getMessage()]);
}
