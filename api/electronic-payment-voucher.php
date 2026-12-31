<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\PagoElectronico\ContabilizacionRegistry;

/**
 * Records an electronic property-tax payment (eCollect / Wompi) in Financiero's
 * accounting as a property tax cash receipt. AMS sends everything needed (the payment
 * has no matching Financiero liquidation) and may send the same payment more
 * than once, so the call is idempotent on `electronic_payment_id`. A booking reversed
 * by api/electronic-payment-voucher-reversal.php is booked again only for a
 * higher `booking_cycle` (0 when AMS sends none; see ContabilizacionRegistry).
 */
AmsEndpoint::post('electronic-payment-voucher', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;
    $request->requireFields(['electronic_payment_id', 'payable_type', 'payable_consecutive', 'cadastral_code', 'payer_identification', 'amount', 'debit_account', 'assessments']);

    if (! is_numeric($input['amount']) || (float) $input['amount'] <= 0) {
        throw new InvalidPayloadException('amount debe ser un número positivo.');
    }

    if (! is_numeric($input['payable_consecutive'])) {
        throw new InvalidPayloadException('payable_consecutive debe ser numérico.');
    }

    $cycle = ContabilizacionRegistry::cycle($input, 0);
    ContabilizacionReciboCaja::validateAssessments($input['assessments']);

    $amount = round((float) $input['amount'], 2);
    $administrativeCharge = round((float) ($input['administrative_charge'] ?? 0), 2);

    if ($administrativeCharge < 0) {
        throw new InvalidPayloadException('administrative_charge no puede ser negativo.');
    }

    $years = ContabilizacionReciboCaja::summarizeAssessments($input['assessments']);
    $assessedTotal = round(array_sum(array_column($years, 'total')), 2);

    if (round($assessedTotal + $administrativeCharge, 2) !== $amount) {
        throw new AmountMismatch("Las vigencias ({$assessedTotal}) más el cargo administrativo ({$administrativeCharge}) no suman el valor pagado {$amount}.");
    }

    // The receipt fee rides on the latest fiscal year, inside that year's total, the way AMS
    // mirrors it for the cash desk. It is booked on concept 35 where the tenant configures
    // it (see ContabilizacionReciboCaja::fiscalYearEntries()); elsewhere it stays part of the receipt total
    // without a line of its own, as AMS v0.1 left it.
    $years = ContabilizacionReciboCaja::assignAdministrativeCharge($years, $administrativeCharge);

    $con = $request->mysqli();

    $write = function () use ($con, $input, $years, $amount): int {
        $currentYear = (int) date('Y');

        $entries = ContabilizacionReciboCaja::buildEntries(
            $con,
            (string) $input['cadastral_code'],
            $years,
            (string) $input['debit_account'],
            $currentYear
        );
        ContabilizacionReciboCaja::assertBalanced($entries['lines']);

        $concept = sprintf(
            'Pago electronico %s %s %d',
            (string) ($input['payment_provider'] ?? 'AMS'),
            (string) $input['payable_type'],
            (int) $input['payable_consecutive']
        );

        return ContabilizacionReciboCaja::recordReceipt(
            $con,
            $entries,
            $concept,
            $amount,
            (string) $input['payer_identification'],
            (string) $input['debit_account'],
            (int) $input['payable_consecutive'],
            $currentYear,
            // Nobody in AMS makes an electronic payment: the one write that skips the closed period.
            WriteGuard::amsElectronicPayment()
        );
    };

    return AmsAnswer::booked(ContabilizacionRegistry::propertyTax($con)->book((string) $input['electronic_payment_id'], [], $cycle, $write));
});
