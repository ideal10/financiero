<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\MissingAccounts;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AbonoAcuerdoService;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;
use Modules\Tesoreria\ParametrosContables;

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
 * recomputes a liquidation. The call is idempotent on `payment_consecutive`.
 * The receipt is dated when it is booked (ContabilizacionReciboCaja::recordReceipt()
 * uses today), exactly as for electronic payments.
 *
 * Both vouchers go through ComprobanteStore: they must balance, and the AMS user
 * who registered the payment (`user_document`, see UsuarioAms) must have both
 * dates open in financiero.
 */
AmsEndpoint::post('agreement-payment-voucher', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;
    $request->requireFields(['payment_consecutive', 'agreement_consecutive', 'cadastral_code', 'payer_identification', 'amount', 'paid_on', 'concept', 'payment_method']);

    if (! is_numeric($input['payment_consecutive']) || ! is_numeric($input['agreement_consecutive'])) {
        throw new InvalidPayloadException('payment_consecutive y agreement_consecutive deben ser numéricos.');
    }

    if (! is_numeric($input['amount']) || (float) $input['amount'] <= 0) {
        throw new InvalidPayloadException('amount debe ser un número positivo.');
    }

    if (! in_array($input['payment_method'], ['bank', 'cash'], true)) {
        throw new InvalidPayloadException('payment_method debe ser bank o cash.');
    }

    if ($input['payment_method'] === 'bank' && empty($input['debit_account'])) {
        throw new InvalidPayloadException('Falta el campo debit_account.');
    }

    $userDocument = UsuarioAms::document($input);
    $paidOn = DateTime::createFromFormat('Y-m-d', (string) $input['paid_on']);

    if (! $paidOn || $paidOn->format('Y-m-d') !== $input['paid_on']) {
        throw new InvalidPayloadException('paid_on debe ser una fecha AAAA-MM-DD.');
    }

    $settledAssessments = $input['settled_assessments'] ?? [];

    if (! is_array($settledAssessments)) {
        throw new InvalidPayloadException('settled_assessments debe ser una lista.');
    }

    ContabilizacionReciboCaja::validateAssessments($settledAssessments, 'vigencia pagada');
    $years = ContabilizacionReciboCaja::summarizeAssessments($settledAssessments);

    $amount = round((float) $input['amount'], 2);
    $paymentConsecutive = (int) $input['payment_consecutive'];
    $payerIdentification = (string) $input['payer_identification'];
    $concept = (string) $input['concept'];
    $paidOnDate = $paidOn->format('Y-m-d');
    $currentYear = (int) date('Y');
    $con = $request->mysqli();

    try {
        // One row per payment already booked; its primary key is what makes a replay safe.
        $con->query(
            'CREATE TABLE IF NOT EXISTS ams_agreement_payment_vouchers (
                payment_consecutive INT NOT NULL PRIMARY KEY,
                id_recibos VARCHAR(255) NOT NULL,
                created_at DATETIME NOT NULL,
                reversed_at DATETIME NULL
            )'
        );

        $stmt = $con->prepare('SELECT id_recibos FROM ams_agreement_payment_vouchers WHERE payment_consecutive = ?');
        $stmt->bind_param('i', $paymentConsecutive);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();

        if ($existing) {
            return AmsAnswer::booked(['already_processed' => true, 'id_recibos' => json_decode($existing['id_recibos'], true) ?: []]);
        }

        $parameters = ParametrosContables::load($con);
        $bridgeAccount = $parameters->bridgeAccount;
        $debitAccount = $input['payment_method'] === 'bank' ? (string) $input['debit_account'] : $parameters->cashAccount;

        if ($bridgeAccount === '' || $debitAccount === '') {
            throw new MissingAccounts(
                'tesoparametros no tiene la cuenta puente (cuentapuente) o la de caja (cuentacaja).',
                [$bridgeAccount === '' ? 'cuenta puente (tesoparametros)' : 'cuenta de caja (tesoparametros)']
            );
        }

        $receiptIds = [];
        $entries = null;
        $settledTotal = 0.0;

        if ($years !== []) {
            $settledTotal = round(array_sum(array_column($years, 'total')), 2);
            $entries = ContabilizacionReciboCaja::buildEntries(
                $con,
                (string) $input['cadastral_code'],
                $years,
                $bridgeAccount,
                $currentYear
            );
            ContabilizacionReciboCaja::assertBalanced($entries['lines']);
        }

        $guard = WriteGuard::forUser(new PeriodoCerrado($con), $userDocument);

        $con->begin_transaction();

        // Stage 1: the collected money enters the bridge account. The bridge line
        // used to be written with an undefined credit, so the voucher never balanced.
        (new ComprobanteStore($con))->create(
            AbonoAcuerdoService::VOUCHER_TYPE,
            $paymentConsecutive,
            $paidOnDate,
            $concept,
            [
                ComprobanteLine::of($debitAccount, $payerIdentification, ContabilizacionReciboCaja::COST_CENTER, $concept, $amount, 0.0),
                ComprobanteLine::of($bridgeAccount, $payerIdentification, ContabilizacionReciboCaja::COST_CENTER, $concept, 0.0, $amount),
            ],
            CabeceraTotals::Full,
            $guard
        );

        // Stage 2: one property tax receipt for the fiscal years this payment settled.
        if ($entries !== null) {
            $receiptIds[] = ContabilizacionReciboCaja::recordReceipt(
                $con,
                $entries,
                $concept,
                $settledTotal,
                $payerIdentification,
                $debitAccount,
                $paymentConsecutive,
                $currentYear,
                $guard
            );
        }

        $receiptIdsJson = json_encode($receiptIds);
        $stmt = $con->prepare('INSERT INTO ams_agreement_payment_vouchers (payment_consecutive, id_recibos, created_at) VALUES (?, ?, NOW())');
        $stmt->bind_param('is', $paymentConsecutive, $receiptIdsJson);
        $stmt->execute();

        $con->commit();
    } catch (mysqli_sql_exception $e) {
        // Two requests for the same payment raced; the other one booked it.
        if ($e->getCode() !== 1062) {
            throw $e;
        }
        $con->rollback();

        return AmsAnswer::booked(['already_processed' => true]);
    }

    return AmsAnswer::booked(['already_processed' => false, 'id_recibos' => $receiptIds]);
});
