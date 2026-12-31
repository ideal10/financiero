<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AbonoAcuerdoService;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;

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
AmsEndpoint::post('agreement-payment-voucher-reversal', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;

    if (! isset($input['payment_consecutive']) || ! is_numeric($input['payment_consecutive'])) {
        throw new InvalidPayloadException('payment_consecutive es obligatorio y debe ser numérico.');
    }

    $paymentConsecutive = (int) $input['payment_consecutive'];
    $userDocument = UsuarioAms::document($input);
    $con = $request->mysqli();

    $table = $con->query("SHOW TABLES LIKE 'ams_agreement_payment_vouchers'")->num_rows;

    if ($table === 0) {
        return AmsAnswer::reversed(['nothing_to_reverse' => true]);
    }

    $stmt = $con->prepare('SELECT id_recibos, reversed_at FROM ams_agreement_payment_vouchers WHERE payment_consecutive = ?');
    $stmt->bind_param('i', $paymentConsecutive);
    $stmt->execute();
    $voucher = $stmt->get_result()->fetch_assoc();

    if (! $voucher) {
        return AmsAnswer::reversed(['nothing_to_reverse' => true]);
    }

    $receiptIds = json_decode($voucher['id_recibos'], true) ?: [];

    if ($voucher['reversed_at'] !== null) {
        return AmsAnswer::reversed(['already_reversed' => true, 'id_recibos' => $receiptIds]);
    }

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

    return AmsAnswer::reversed(['already_reversed' => false, 'id_recibos' => $receiptIds]);
});
