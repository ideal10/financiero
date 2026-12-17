<?php

// JSON endpoint: PHP notices from the legacy bootstrap (comun.inc) must not corrupt the body.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use App\Accounting\ClosedPeriod;
use App\Accounting\Voucher\InvalidVoucherWrite;
use App\Accounting\Voucher\WriteGuard;
use App\Http\JsonResponse;
use App\Treasury\ElectronicPayment\BookingRegistry;
use App\Treasury\ElectronicPayment\ElectronicPaymentReversal;
use App\Treasury\ElectronicPayment\ReversalRefused;
use App\Treasury\PropertyTax\Accounting\AmsUser;
use App\Treasury\PropertyTax\Accounting\InvalidPayloadException;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * Undoes what api/electronic-payment-voucher.php (property tax) or
 * api/ica-electronic-payment-voucher.php (ICA) booked for an electronic
 * payment AMS reversed, up to `booking_cycle` (see BookingRegistry).
 *
 * Idempotent: a payment never booked, or already reversed, answers ok
 * untouched. Unlike the bookings, dated the day they are made, it changes an
 * older voucher, so its period must be open: for the user AMS names
 * (`user_document`, see AmsUser: staff retrying it), or for at least one user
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
    $cycle = BookingRegistry::cycle($input);

    $con = conectar_v7();
    $con->set_charset('utf8');

    $guard = array_key_exists(AmsUser::FIELD, $input) ? AmsUser::guard($con, $input) : WriteGuard::forAnyUser(new ClosedPeriod($con));

    JsonResponse::send(200, (new ElectronicPaymentReversal($con))->reverse((string) $paymentId, $cycle, $guard));
} catch (InvalidPayloadException|InvalidVoucherWrite|ReversalRefused $e) {
    JsonResponse::send(422, ['error' => $e->getMessage()]);
} catch (Throwable $e) {
    JsonResponse::send(500, ['error' => $e->getMessage()]);
}
