<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AbonoAcuerdoService;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;
use Modules\Tesoreria\PuenteAms\DocumentoContable;
use Modules\Tesoreria\PuenteAms\RegistroContable;

/**
 * Undoes what api/agreement-payment-voucher.php booked for a payment that AMS
 * reversed: the bridge-account comprobante (type 34) and every predial receipt
 * (comprobante type 5, receipt row, budget lines) it created are voided. The
 * comprobantes are annulled through ComprobanteStore (estado 0 on the header and
 * its lines), the way the retired flow deactivated them, instead of being
 * offset with new entries, and only if the AMS user who reversed the payment
 * (`user_document`, see UsuarioAms) has their dates open in financiero.
 *
 * Idempotent: a payment already reversed answers ok untouched, and so does one
 * never booked, which can no longer be booked in that `booking_cycle` (0 when
 * AMS sends none; see RegistroContable).
 */
AmsEndpoint::post('agreement-payment-voucher-reversal', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;

    if (! is_numeric($input['payment_consecutive'] ?? null)) {
        throw new InvalidPayloadException('payment_consecutive es obligatorio y debe ser numérico.');
    }

    $con = $request->mysqli();
    $document = DocumentoContable::agreementPayment((int) $input['payment_consecutive'], DocumentoContable::cycle($input, 0));

    return AmsAnswer::reversed((new RegistroContable($con, $request))->reverse([$document], static function (DocumentoContable $document, array $reference) use ($con, $input): void {
        $guard = UsuarioAms::guard($con, $input);
        (new ComprobanteStore($con))->annulIfStanding(new ComprobanteKey(AbonoAcuerdoService::VOUCHER_TYPE, (int) $document->id), $guard);
        foreach ($reference['id_recibos'] as $receiptId) {
            ContabilizacionReciboCaja::voidReceipt($con, (int) $receiptId, $guard);
        }
    }));
});
