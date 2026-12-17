<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Http\JsonResponse;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AbonoAcuerdoService;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Undoes what api/agreement-payment-voucher.php booked for a payment that AMS
 * reversed: the bridge-account comprobante (type 34) and every predial receipt
 * (comprobante type 5, receipt row, budget lines) it created are voided. The
 * comprobantes are annulled through ComprobanteStore (estado 0 on the header and
 * its lines), the way the retired flow deactivated them, instead of being
 * offset with new entries, and only if the AMS user who reversed the payment
 * (`user_document`, see UsuarioAms) has their dates open in financiero.
 *
 * Idempotent: a payment that was never booked, or is already reversed, answers
 * ok without touching anything.
 */
$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input) || ! isset($input['payment_consecutive']) || ! is_numeric($input['payment_consecutive'])) {
    JsonResponse::send(422, ['error' => 'payment_consecutive is required and must be numeric.']);
}

$paymentConsecutive = (int) $input['payment_consecutive'];

try {
    $userDocument = UsuarioAms::document($input);
} catch (InvalidPayloadException $e) {
    JsonResponse::send(422, ['error' => $e->getMessage()]);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$con = null;

try {
    $con = conectar_v7();
    $con->set_charset('utf8');

    $table = $con->query("SHOW TABLES LIKE 'ams_agreement_payment_vouchers'")->num_rows;

    if ($table === 0) {
        JsonResponse::send(200, ['ok' => true, 'nothing_to_reverse' => true]);
    }

    $stmt = $con->prepare('SELECT id_recibos, reversed_at FROM ams_agreement_payment_vouchers WHERE payment_consecutive = ?');
    $stmt->bind_param('i', $paymentConsecutive);
    $stmt->execute();
    $voucher = $stmt->get_result()->fetch_assoc();

    if (! $voucher) {
        JsonResponse::send(200, ['ok' => true, 'nothing_to_reverse' => true]);
    }

    if ($voucher['reversed_at'] !== null) {
        JsonResponse::send(200, ['ok' => true, 'already_reversed' => true]);
    }

    $receiptIds = json_decode($voucher['id_recibos'], true) ?: [];

    $guard = WriteGuard::forUser(new PeriodoCerrado($con), $userDocument);

    $con->begin_transaction();

    $voidVoucher = function (int $voucherType, int $number) use ($con, $guard): void {
        $key = new ComprobanteKey($voucherType, $number);

        if ((new ComprobanteReader($con))->activeHeaderExists($key)) {
            (new ComprobanteStore($con))->annul($key, $guard);
        }
    };

    $voidVoucher(AbonoAcuerdoService::VOUCHER_TYPE, $paymentConsecutive);

    foreach ($receiptIds as $receiptId) {
        $receiptId = (int) $receiptId;

        $stmt = $con->prepare("UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = ?");
        $stmt->bind_param('i', $receiptId);
        $stmt->execute();

        $stmt = $con->prepare("UPDATE tesoreciboscaja_det SET estado = 'N' WHERE id_recibos = ?");
        $stmt->bind_param('i', $receiptId);
        $stmt->execute();

        $stmt = $con->prepare('DELETE FROM pptorecibocajappto WHERE idrecibo = ?');
        $stmt->bind_param('i', $receiptId);
        $stmt->execute();

        $voidVoucher(ContabilizacionReciboCaja::VOUCHER_TYPE, $receiptId);
    }

    $stmt = $con->prepare('UPDATE ams_agreement_payment_vouchers SET reversed_at = NOW() WHERE payment_consecutive = ?');
    $stmt->bind_param('i', $paymentConsecutive);
    $stmt->execute();

    $con->commit();

    JsonResponse::send(200, ['ok' => true, 'already_reversed' => false, 'id_recibos' => $receiptIds]);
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
