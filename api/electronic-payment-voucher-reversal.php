<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Http\JsonResponse;
use Modules\Tesoreria\PagoElectronico\ContabilizacionRegistry;
use Modules\Tesoreria\PagoElectronico\PagoElectronicoReversal;
use Modules\Tesoreria\PagoElectronico\ReversalRefused;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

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
$input = json_decode(file_get_contents('php://input'), true);

if (! is_array($input)) {
    JsonResponse::send(422, ['error' => 'The request body must be a JSON object.']);
}

$paymentId = $input['electronic_payment_id'] ?? null;

if ((! is_string($paymentId) && ! is_int($paymentId)) || trim((string) $paymentId) === '') {
    JsonResponse::send(422, ['error' => 'Missing field: electronic_payment_id']);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $cycle = ContabilizacionRegistry::cycle($input);

    $con = conectar_v7();
    $con->set_charset('utf8');

    $guard = array_key_exists(UsuarioAms::FIELD, $input) ? UsuarioAms::guard($con, $input) : WriteGuard::forAnyUser(new PeriodoCerrado($con));

    JsonResponse::send(200, (new PagoElectronicoReversal($con))->reverse((string) $paymentId, $cycle, $guard));
} catch (InvalidPayloadException|InvalidComprobanteWrite|ReversalRefused $e) {
    JsonResponse::send(422, ['error' => $e->getMessage()]);
} catch (Throwable $e) {
    JsonResponse::send(500, ['error' => $e->getMessage()]);
}
