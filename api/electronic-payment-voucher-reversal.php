<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\PagoElectronico\PagoElectronicoReversal;
use Modules\Tesoreria\PuenteAms\DocumentoContable;

/**
 * Undoes what api/electronic-payment-voucher.php (property tax) or
 * api/ica-electronic-payment-voucher.php (ICA) booked for an electronic
 * payment AMS reversed, up to `booking_cycle` (see RegistroContable).
 *
 * Idempotent: a payment already reversed answers ok untouched, and so does one
 * never booked, which can no longer be booked in that cycle. The voucher's
 * period must be open: for the user AMS names (`user_document`, see UsuarioAms:
 * staff retrying it), or for at least one user when AMS reverses the payment by
 * itself and names nobody.
 */
AmsEndpoint::post('electronic-payment-voucher-reversal', static function (AmsRequest $request): AmsAnswer {
    $payment = DocumentoContable::electronicPayment($request->input['electronic_payment_id'] ?? null, DocumentoContable::cycle($request->input));

    return AmsAnswer::reversed((new PagoElectronicoReversal($request->mysqli(), $request))->reverse($payment));
});
