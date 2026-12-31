<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use App\Money\Cents;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\MissingAccounts;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AbonoAcuerdoService;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\SaldoAcuerdo;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;
use Modules\Tesoreria\ParametrosContables;
use Modules\Tesoreria\PuenteAms\AsientoContable;
use Modules\Tesoreria\PuenteAms\DocumentoContable;
use Modules\Tesoreria\PuenteAms\RegistroContable;

/**
 * Books an AMS agreement payment ("abono") in Financiero's accounting with the
 * two stages the retired abono flow used:
 *
 *   1. the money collected goes into the bridge account (comprobante type 34):
 *      debit bank/cash, credit `tesoparametros.cuentapuente`;
 *   2. every fiscal year the payment brought to fully covered gets one property tax
 *      cash receipt (comprobante type 5) whose entries settle against the bridge
 *      account instead of the bank.
 *
 * AMS decides which years are settled and sends their amounts, so nothing here
 * recomputes a liquidation; with the last payment, what entered the bridge
 * account must be what left it (SaldoAcuerdo). The call is idempotent on `payment_consecutive`
 * and `booking_cycle` (0 when AMS sends none; see RegistroContable). Both
 * vouchers are dated `paid_on`.
 *
 * Both go through ComprobanteStore: they must balance, and the AMS user who
 * registered the payment (`user_document`, see UsuarioAms) must have that date
 * open in financiero.
 */
AmsEndpoint::post('agreement-payment-voucher', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;

    if (! is_numeric($input['payment_consecutive'] ?? null)) {
        throw new InvalidPayloadException('payment_consecutive es obligatorio y debe ser numérico.');
    }

    $paymentConsecutive = (int) $input['payment_consecutive'];
    $con = $request->mysqli();
    $document = DocumentoContable::agreementPayment($paymentConsecutive, DocumentoContable::cycle($input, 0));

    return (new RegistroContable($con, $request))->book($document, static function (bool $isBookedBefore) use ($con, $request, $input, $paymentConsecutive): AsientoContable {
        $request->requireFields(['agreement_consecutive', 'cadastral_code', 'payer_identification', 'amount', 'paid_on', 'concept', 'payment_method']);

        if (! is_numeric($input['agreement_consecutive'])) {
            throw new InvalidPayloadException('agreement_consecutive debe ser numérico.');
        }

        $amount = $request->cents($input['amount'], 'amount');

        if ($amount <= 0) {
            throw new InvalidPayloadException('amount debe ser positivo.');
        }

        if (! in_array($input['payment_method'], ['bank', 'cash'], true)) {
            throw new InvalidPayloadException('payment_method debe ser bank o cash.');
        }

        if ($input['payment_method'] === 'bank' && empty($input['debit_account'])) {
            throw new InvalidPayloadException('Falta el campo debit_account.');
        }

        $guard = UsuarioAms::guard($con, $input);
        $paidOn = $request->date('paid_on');
        $years = ContabilizacionReciboCaja::summarizeAssessments($request, $input['settled_assessments'] ?? [], 'vigencia pagada');
        SaldoAcuerdo::assertSettled($request);

        $payerIdentification = (string) $input['payer_identification'];
        $concept = (string) $input['concept'];

        $parameters = ParametrosContables::load($con);
        $bridgeAccount = $parameters->bridgeAccount;
        $debitAccount = $input['payment_method'] === 'bank' ? (string) $input['debit_account'] : $parameters->cashAccount;

        $missing = array_keys(['cuenta puente (tesoparametros)' => $bridgeAccount, 'cuenta de caja (tesoparametros)' => $debitAccount], '', true);

        if ($missing !== []) {
            throw new MissingAccounts('Falta parametrizar: ' . implode(' y ', $missing) . '.', $missing);
        }

        $entries = null;

        // A year with nothing to pay is settled by any payment, and alone it has nothing to book.
        if (array_any($years, fn (array $year): bool => $year['total'] !== 0 || $year['property_incentive_discount'] !== 0)) {
            $entries = ContabilizacionReciboCaja::buildEntries(
                $con,
                (string) $input['cadastral_code'],
                $years,
                $bridgeAccount,
                ContabilizacionReciboCaja::fiscalYear($paidOn)
            );
        }

        $guard->assertOpen([$paidOn]);

        $bridgeLines = [
            ['account' => $debitAccount, 'debit' => $amount, 'credit' => 0],
            ['account' => $bridgeAccount, 'debit' => 0, 'credit' => $amount],
        ];

        return new AsientoContable([...$bridgeLines, ...$entries['lines'] ?? []], $amount, $paidOn, static function () use ($con, $isBookedBefore, $paymentConsecutive, $paidOn, $concept, $bridgeLines, $payerIdentification, $guard, $years, $entries, $debitAccount): array {
            // Stage 1: the collected money enters the bridge account. The voucher has the payment's number,
            // so a payment booked again takes the place of its annulled one: the accounting reports
            // join lines and headers by number, and would add the lines of both. Any other annulled voucher
            // with that number is of a payment registered at the desk (tesoabono), and stays.
            $store = new ComprobanteStore($con);
            $key = new ComprobanteKey(AbonoAcuerdoService::VOUCHER_TYPE, $paymentConsecutive);
            $lines = array_map(
                fn (array $line): ComprobanteLine => ComprobanteLine::ofCents($line['account'], $payerIdentification, ContabilizacionReciboCaja::COST_CENTER, $concept, $line['debit'], $line['credit']),
                $bridgeLines
            );
            $isBookedBefore && ! $store->reader()->activeHeaderExists($key)
                ? $store->rewrite($key, $paidOn, $concept, $lines, CabeceraTotals::Full, $guard)
                : $store->create($key->type, $key->number, $paidOn, $concept, $lines, CabeceraTotals::Full, $guard);

            // Stage 2: one property tax receipt for the fiscal years this payment settled.
            return ['id_recibos' => $entries === null ? [] : [ContabilizacionReciboCaja::recordReceipt(
                $con,
                $entries,
                $concept,
                Cents::sum(array_column($years, 'total')),
                $payerIdentification,
                $debitAccount,
                $paymentConsecutive,
                $paidOn,
                $guard
            )]];
        });
    });
}, takesDryRun: true);
