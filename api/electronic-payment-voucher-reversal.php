<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;
use Modules\Tesoreria\PagoElectronico\ContabilizacionRegistry;
use Modules\Tesoreria\PagoElectronico\PagoElectronicoReversal;

/**
 * Undoes what api/electronic-payment-voucher.php (property tax) or
 * api/ica-electronic-payment-voucher.php (ICA) booked for an electronic
 * payment AMS reversed, up to `booking_cycle` (see ContabilizacionRegistry).
 *
 * Idempotent: a payment never booked, or already reversed, answers ok
 * untouched. Unlike the bookings, dated the day they are made, it changes an
 * older voucher, so its period must be open: for the user AMS names
 * (`user_document`, see UsuarioAms: staff retrying it), or for at least one user
 * when AMS reverses the payment by itself and names nobody.
 */
AmsEndpoint::post('electronic-payment-voucher-reversal', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;
    $paymentId = $input['electronic_payment_id'] ?? null;

    if ((! is_string($paymentId) && ! is_int($paymentId)) || trim((string) $paymentId) === '') {
        throw new InvalidPayloadException('Falta el campo electronic_payment_id.');
    }

    $cycle = ContabilizacionRegistry::cycle($input);
    $con = $request->mysqli();
    $guard = array_key_exists(UsuarioAms::FIELD, $input) ? UsuarioAms::guard($con, $input) : WriteGuard::forAnyUser(new PeriodoCerrado($con));

    return AmsAnswer::reversed((new PagoElectronicoReversal($con))->reverse((string) $paymentId, $cycle, $guard));
});
