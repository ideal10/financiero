<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use App\Money\Cents;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\PagoElectronico\FechaPago;
use Modules\Tesoreria\PuenteAms\AsientoContable;
use Modules\Tesoreria\PuenteAms\DocumentoContable;
use Modules\Tesoreria\PuenteAms\RegistroContable;

/**
 * Records an electronic property-tax payment (eCollect / Wompi) in Financiero's
 * accounting as a property tax cash receipt, dated `paid_on` (see FechaPago).
 * AMS sends everything needed (the payment has no matching Financiero
 * liquidation) and may send the same payment more than once, so the call is
 * idempotent on `electronic_payment_id`. A booking reversed by
 * api/electronic-payment-voucher-reversal.php is booked again only for a
 * higher `booking_cycle` (0 when AMS sends none; see RegistroContable).
 */
AmsEndpoint::post('electronic-payment-voucher', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;
    $con = $request->mysqli();
    $document = DocumentoContable::electronicPayment($input['electronic_payment_id'] ?? null, DocumentoContable::cycle($input, 0));

    return (new RegistroContable($con, $request))->book($document, static function () use ($con, $request, $input): AsientoContable {
        $request->requireFields(['payable_type', 'payable_consecutive', 'cadastral_code', 'payer_identification', 'amount', 'debit_account', 'assessments']);

        if (! is_numeric($input['payable_consecutive'])) {
            throw new InvalidPayloadException('payable_consecutive debe ser numérico.');
        }

        $paid = FechaPago::of($con, $request);
        $amount = $request->cents($input['amount'], 'amount');
        $administrativeCharge = $request->cents($input['administrative_charge'] ?? '0', 'administrative_charge');

        if ($amount <= 0 || $administrativeCharge < 0) {
            throw new InvalidPayloadException($amount <= 0 ? 'amount debe ser positivo.' : 'administrative_charge no puede ser negativo.');
        }

        $years = ContabilizacionReciboCaja::summarizeAssessments($request, $input['assessments']);
        $assessedTotal = Cents::sum(array_column($years, 'total'));

        if ($assessedTotal + $administrativeCharge !== $amount) {
            throw new AmountMismatch(sprintf(
                'Las vigencias (%s) más el cargo administrativo (%s) no suman el valor pagado %s.',
                Cents::toString($assessedTotal),
                Cents::toString($administrativeCharge),
                Cents::toString($amount)
            ));
        }

        // The receipt fee rides on the latest fiscal year, inside that year's total, the way AMS
        // mirrors it for the cash desk, and is booked on concept 35.
        $years = ContabilizacionReciboCaja::assignAdministrativeCharge($years, $administrativeCharge);

        $entries = ContabilizacionReciboCaja::buildEntries(
            $con,
            (string) $input['cadastral_code'],
            $years,
            (string) $input['debit_account'],
            ContabilizacionReciboCaja::fiscalYear($paid->date)
        );
        $paid->guard->assertOpen([$paid->date]);

        $concept = sprintf(
            'Pago electronico %s %s %d',
            (string) ($input['payment_provider'] ?? 'AMS'),
            (string) $input['payable_type'],
            (int) $input['payable_consecutive']
        );

        return new AsientoContable($entries['lines'], $amount, $paid->date, fn (): array => ['id_recibos' => ContabilizacionReciboCaja::recordReceipt(
            $con,
            $entries,
            $concept,
            $amount,
            (string) $input['payer_identification'],
            (string) $input['debit_account'],
            (int) $input['payable_consecutive'],
            $paid->date,
            $paid->guard
        )]);
    });
}, takesDryRun: true);
