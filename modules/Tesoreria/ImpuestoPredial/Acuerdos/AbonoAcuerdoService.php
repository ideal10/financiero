<?php

namespace Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use AMS\ApiException;
use AMS\PropertyTax;
use App\Money\Cents;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ParametrosContables;
use Modules\Tesoreria\ReciboCaja\OrigenRecibo;
use Exception;
use mysqli;
use Throwable;

/**
 * Agreement payments ("abonos") recorded at the financiero cash desk
 * (tesoreria/predial_abonos/crear/teso-abonosPredialCrear.php).
 *
 * AMS owns the agreement: every payment is first recorded there as an
 * AgreementPayment, and its consecutive numbers the local payment
 * (`tesoabono.id_abono`) and its vouchers (comprobante type 34, reversed as
 * 2034). The DFU migration gave every legacy abono the AMS consecutive of its
 * payment, so one number links both systems, and payments booked from AMS
 * (api/agreement-payment-voucher.php) share the same type 34 series without
 * colliding.
 *
 * Local writes run in one transaction. When they fail after AMS recorded the
 * payment, the AMS payment is reversed; a reversal reaches AMS last, so a
 * failure there leaves nothing changed locally.
 *
 * The receipt of the fiscal years a payment settles is built with the shared
 * property tax rules (ContabilizacionReciboCaja), the same ones the electronic and
 * AMS agreement receipts use.
 *
 * Every voucher goes through ComprobanteStore with the caller's guard. A reversal
 * leaves the original vouchers active and books their opposite: the receipt's
 * as type 2005 with its number (it used to be a second type 5 header with the
 * same number) and the payment's as type 2034 with the reversal's number (the
 * payment's header used to be voided with its lines left active).
 *
 * A payment request is:
 *   amount: float, the money collected
 *   collected_via: 'bank' or 'cash'
 *   bank_account: string, required when collected_via is 'bank'
 *   agreement: consecutive (AMS Agreement consecutive), cadastral_code,
 *     payer_identification, fiscal_year, concept, paid_amount (what earlier
 *     payments already paid) and installments (number, amount)
 *   settled_years: the fiscal years this payment settles, as year amounts in
 *     cents (see ContabilizacionReciboCaja)
 */
class AbonoAcuerdoService
{
    public const VOUCHER_TYPE = 34;

    public const REVERSAL_VOUCHER_TYPE = 2034;

    /** `tesoabono.tipomovimiento` of a payment and of its reversal. */
    private const PAYMENT_MOVEMENT = '201';

    private const REVERSAL_MOVEMENT = '401';

    /** @var mysqli */
    private $con;

    /** @var PropertyTax|null */
    private $ams;

    public function __construct(mysqli $con, ?PropertyTax $ams = null)
    {
        $this->con = $con;
        $this->ams = $ams;
    }

    /**
     * Records a payment: the AMS payment, the local payment and its fiscal
     * years, the receipt for the years it settles and both vouchers.
     *
     * @param array<string, mixed> $payment a payment request
     *
     * @return int the payment's consecutive (the AMS payment consecutive)
     */
    public function record(string $userId, array $payment, string $date, WriteGuard $guard): int
    {
        $parameters = ParametrosContables::load($this->con);
        $agreement = $payment['agreement'];
        $amount = (float) $payment['amount'];
        $collectedVia = $payment['collected_via'];
        $debitAccount = $collectedVia === 'bank' ? (string) ($payment['bank_account'] ?? '') : $parameters->cashAccount;

        if ($parameters->bridgeAccount === '' || $debitAccount === '') {
            throw new Exception('Configure the bridge account (cuentapuente) and the cash account (cuentacaja) in tesoparametros.');
        }

        OrigenRecibo::ensureColumns($this->con);
        $settledYears = $payment['settled_years'] ?? [];
        $settledTotal = Cents::sum(array_column($settledYears, 'total'));

        // The receipt entries are built before anything is written, so the payment can still be refused.
        $entries = null;

        if ($settledYears !== []) {
            $entries = ContabilizacionReciboCaja::buildEntries(
                $this->con,
                (string) $agreement['cadastral_code'],
                $settledYears,
                $parameters->bridgeAccount,
                (int) date('Y')
            );
        }

        // The AMS payment's consecutive numbers the local payment.
        $consecutive = $this->recordAmsPayment($agreement, $amount);
        $concept = ucfirst((string) $agreement['concept']);

        $this->con->begin_transaction();

        try {
            $paymentMovement = self::PAYMENT_MOVEMENT;
            $sql = "SELECT COUNT(*) AS total FROM tesoabono WHERE id_abono = $consecutive AND tipomovimiento = '$paymentMovement'";

            if ((int) $this->con->query($sql)->fetch_assoc()['total'] > 0) {
                throw new Exception("A payment numbered $consecutive, the number AMS assigned, already exists.");
            }

            $this->insertPayment([
                'id' => $consecutive,
                'agreement' => (int) $agreement['consecutive'],
                'date' => $date,
                'third_party' => (string) $agreement['payer_identification'],
                'amount' => $amount,
                'concept' => $concept,
                'state' => 'S',
                'movement' => $paymentMovement,
                'closing' => $consecutive,
                'collected_via' => $collectedVia === 'bank' ? 'banco' : 'caja',
                'bank_account' => $debitAccount,
                'user' => $userId,
                'receipt' => 0,
            ]);

            if ($entries !== null) {
                $this->insertSettledYears($consecutive, (string) $agreement['cadastral_code'], $settledYears, (int) $agreement['consecutive']);
                $receiptId = $this->insertReceipt($consecutive, $concept, $debitAccount, $settledTotal, $collectedVia);
                $this->recordReceiptVoucher($receiptId, $concept, (string) $agreement['payer_identification'], $entries, $guard);
            }

            $this->recordPaymentVoucher([
                'number' => $consecutive,
                'type' => self::VOUCHER_TYPE,
                'concept' => $concept,
                'amount' => $amount,
                'fiscal_year' => (string) $agreement['fiscal_year'],
                'debit_account' => $debitAccount,
                'bridge_account' => $parameters->bridgeAccount,
                'third_party' => (string) $agreement['payer_identification'],
            ], $date, false, $guard);

            $this->con->commit();
        } catch (Throwable $e) {
            $this->con->rollback();

            try {
                $this->ams()->reverseAgreementPayment($consecutive);
            } catch (Throwable $reversalError) {
                throw new Exception(
                    "The payment was not saved ({$e->getMessage()}), and AMS payment $consecutive could not be "
                    . "reversed ({$reversalError->getMessage()}). Reverse that payment in AMS.",
                    0,
                    $e
                );
            }

            throw $e;
        }

        \insertAuditoria('teso_auditoria', 'teso_funciones_id', 3, 'Crear', $consecutive);

        return $consecutive;
    }

    /**
     * Reverses a payment: its fiscal years, receipt and vouchers locally, then
     * its AMS payment.
     *
     * @return int the reversal's consecutive
     */
    public function reverse(int $paymentId, string $userId, string $description, string $date, WriteGuard $guard): int
    {
        $payment = $this->findPayment($paymentId);

        if ($payment === null) {
            throw new Exception("Payment $paymentId does not exist or was already reversed.");
        }

        $amsPayment = $this->amsPaymentOf($payment);
        $bridgeAccount = ParametrosContables::load($this->con)->bridgeAccount;
        $reversalId = $this->latestPaymentNumber() + 1;
        $paymentMovement = self::PAYMENT_MOVEMENT;

        $this->con->begin_transaction();

        try {
            mysqli_query(
                $this->con,
                "UPDATE tesoabono SET estado = 'N' WHERE tipomovimiento = '$paymentMovement' AND id_abono = $paymentId"
            );

            $this->insertPayment([
                'id' => $reversalId,
                'agreement' => $payment['agreement'],
                'date' => $date,
                'third_party' => $payment['third_party'],
                'amount' => $payment['amount'],
                'concept' => $description,
                'state' => 'S',
                'movement' => self::REVERSAL_MOVEMENT,
                'closing' => $payment['closing'],
                'collected_via' => $payment['collected_via'],
                'bank_account' => $payment['bank_account'],
                'user' => $userId,
                'receipt' => $payment['receipt'],
            ]);

            if ($payment['settled_years'] !== []) {
                mysqli_query(
                    $this->con,
                    "UPDATE tesoabono_det SET estado = 'N'
                     WHERE tipomovimiento = '$paymentMovement' AND estado = 'S' AND id_abono = $paymentId"
                );
                $reversalMovement = self::REVERSAL_MOVEMENT;

                foreach ($payment['settled_years'] as $year) {
                    mysqli_query(
                        $this->con,
                        "INSERT INTO tesoabono_det (id_abono, vigencia, codcatastral, valor, estado, tipomovimiento)
                         VALUES ($reversalId, '$year[fiscal_year]', '$year[cadastral_code]', '$year[amount]', 'S', '$reversalMovement')"
                    );

                    // The agreement's fiscal year is owed again.
                    mysqli_query(
                        $this->con,
                        "UPDATE tesoacuerdopredial_det SET estado = 'S'
                         WHERE idacuerdo = '$payment[agreement]' AND vigencia = '$year[fiscal_year]'"
                    );
                }
            }

            if ($payment['receipt'] > 0) {
                $receipt = $this->annulReceipt($payment['receipt']);
                $this->reverseReceiptVoucher($payment['receipt'], 'Reversión de ' . $receipt['description'], $guard);
            }

            $this->recordPaymentVoucher([
                'number' => $reversalId,
                'type' => self::REVERSAL_VOUCHER_TYPE,
                'concept' => $description,
                'amount' => $payment['amount'],
                'fiscal_year' => $payment['fiscal_year'],
                'debit_account' => $payment['bank_account'],
                'bridge_account' => $bridgeAccount,
                'third_party' => $payment['third_party'],
            ], $date, true, $guard);

            // The AMS payment is reversed last: if AMS refuses, nothing changed here.
            $this->reverseAmsPayment($amsPayment);
            $this->con->commit();
        } catch (Throwable $e) {
            $this->con->rollback();

            throw $e;
        }

        \insertAuditoria('teso_auditoria', 'teso_funciones_id', 3, 'Reversar', $reversalId);

        return $reversalId;
    }

    /**
     * The AMS payment behind a local payment. Payments saved before the abono
     * fix by the v0.2 screen kept their own number and left `cierre` empty;
     * their receipt carries the AMS payment consecutive as `id_recaudo`. Every
     * other payment shares its number with its AMS payment.
     *
     * @param array{id: int, closing: int, receipt: int} $payment
     */
    public function amsPaymentOf(array $payment): int
    {
        if ($payment['closing'] === 0 && $payment['receipt'] > 0) {
            $receiptId = $payment['receipt'];
            $result = mysqli_query($this->con, "SELECT id_recaudo FROM tesoreciboscaja WHERE id_recibos = $receiptId");
            $row = $result ? $result->fetch_assoc() : null;

            if (empty($row['id_recaudo'])) {
                throw new Exception("Cash receipt $receiptId of payment {$payment['id']} was not found.");
            }

            return (int) $row['id_recaudo'];
        }

        return $payment['id'];
    }

    /**
     * The AMS property tax client.
     */
    private function ams(): PropertyTax
    {
        if ($this->ams === null) {
            $this->ams = new PropertyTax();
        }

        return $this->ams;
    }

    /**
     * Records the payment against the AMS Agreement. AMS records the money
     * collected the way the DFU migration recorded legacy payments: it is
     * applied to the installments in order, each up to what is still owed on
     * it.
     *
     * @param array<string, mixed> $agreement
     *
     * @return int the AMS payment consecutive
     */
    private function recordAmsPayment(array $agreement, float $amount): int
    {
        if ($amount <= 0) {
            throw new Exception('The payment amount must be greater than zero.');
        }

        $alreadyPaid = (float) ($agreement['paid_amount'] ?? 0);
        $scheduled = 0.0;
        $applied = 0.0;
        $installments = [];

        foreach ($agreement['installments'] ?? [] as $installment) {
            $installmentAmount = (float) $installment['amount'];
            $owed = max(0.0, min($installmentAmount, $scheduled + $installmentAmount - $alreadyPaid));
            $scheduled += $installmentAmount;

            if ($owed <= 0 || $applied >= $amount) {
                continue;
            }

            $part = round(min($owed, $amount - $applied), 2);
            $installments[] = ['number' => (int) $installment['number'], 'amount' => $part];
            $applied += $part;
        }

        if ($installments === []) {
            throw new Exception('The agreement has no installment left to apply the payment to.');
        }

        if (round($applied, 2) < round($amount, 2)) {
            throw new Exception("The payment ({$amount}) exceeds what is owed on the agreement installments ({$applied}).");
        }

        $amsPayment = $this->ams()->recordAgreementPayment((int) $agreement['consecutive'], $installments);

        if (! isset($amsPayment['consecutive'])) {
            throw new Exception('AMS did not return a consecutive for the agreement payment.');
        }

        return (int) $amsPayment['consecutive'];
    }

    /**
     * Reverses one AMS AgreementPayment. A payment AMS does not know (a legacy
     * payment the DFU migration could not apply to any installment) has
     * nothing to reverse there.
     */
    private function reverseAmsPayment(int $amsPayment): void
    {
        try {
            $this->ams()->reverseAgreementPayment($amsPayment);
        } catch (ApiException $e) {
            if ($e->statusCode !== 404) {
                throw $e;
            }
        }
    }

    /**
     * @param array<string, mixed> $row the payment's tesoabono columns, by English name
     */
    private function insertPayment(array $row): void
    {
        $stmt = $this->con->prepare(
            "INSERT INTO tesoabono (id_abono, idacuerdo, fecha, tercero, valortotal, concepto, estado, tipomovimiento, cierre,
                recaudado, cuentacaja, cuentabanco, usuario, recibo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', ?, ?, ?)"
        );
        $stmt->bind_param(
            'iissdsssisssi',
            $row['id'],
            $row['agreement'],
            $row['date'],
            $row['third_party'],
            $row['amount'],
            $row['concept'],
            $row['state'],
            $row['movement'],
            $row['closing'],
            $row['collected_via'],
            $row['bank_account'],
            $row['user'],
            $row['receipt']
        );
        $stmt->execute();
    }

    /**
     * @param array<int, array<string, int|bool>> $years year amounts
     */
    private function insertSettledYears(int $paymentId, string $cadastralCode, array $years, int $agreement): void
    {
        $movement = self::PAYMENT_MOVEMENT;
        $detail = $this->con->prepare(
            "INSERT INTO tesoabono_det (id_abono, vigencia, codcatastral, valor, estado, tipomovimiento) VALUES (?, ?, ?, ?, 'S', ?)"
        );
        $settled = $this->con->prepare("UPDATE tesoacuerdopredial_det SET estado = 'P' WHERE vigencia = ? AND idacuerdo = ?");

        foreach ($years as $year) {
            $fiscalYear = (string) $year['fiscal_year'];
            $total = Cents::toString($year['total']);
            $detail->bind_param('issss', $paymentId, $fiscalYear, $cadastralCode, $total, $movement);
            $detail->execute();

            // The agreement's fiscal year is now paid.
            $settled->bind_param('si', $fiscalYear, $agreement);
            $settled->execute();
        }
    }

    private function latestPaymentNumber(): int
    {
        $result = mysqli_query($this->con, 'SELECT MAX(id_abono) AS id FROM tesoabono');
        $row = $result ? $result->fetch_assoc() : null;

        return (int) ($row['id'] ?? 0);
    }

    /**
     * An active payment with its agreement's fiscal year and the years it
     * settled.
     *
     * @return array<string, mixed>|null
     */
    private function findPayment(int $paymentId): ?array
    {
        $movement = self::PAYMENT_MOVEMENT;
        $result = mysqli_query(
            $this->con,
            "SELECT a.id_abono, a.idacuerdo, a.tercero, a.valortotal, a.cierre, a.recaudado, a.cuentabanco, a.recibo, ac.vigencia
             FROM tesoabono a
             INNER JOIN tesoacuerdopredial ac ON a.idacuerdo = ac.idacuerdo
             WHERE a.tipomovimiento = '$movement' AND a.estado = 'S' AND a.id_abono = $paymentId"
        );
        $row = $result ? $result->fetch_assoc() : null;

        if (! $row) {
            return null;
        }

        $result = mysqli_query(
            $this->con,
            "SELECT vigencia, codcatastral, valor FROM tesoabono_det
             WHERE tipomovimiento = '$movement' AND estado = 'S' AND id_abono = $paymentId"
        );
        $years = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];

        return [
            'id' => (int) $row['id_abono'],
            'agreement' => (int) $row['idacuerdo'],
            'third_party' => (string) $row['tercero'],
            'amount' => (float) $row['valortotal'],
            'closing' => (int) $row['cierre'],
            'collected_via' => (string) $row['recaudado'],
            'bank_account' => (string) $row['cuentabanco'],
            'receipt' => (int) $row['recibo'],
            'fiscal_year' => (string) $row['vigencia'],
            'settled_years' => array_map(function (array $year): array {
                return [
                    'fiscal_year' => (string) $year['vigencia'],
                    'cadastral_code' => (string) $year['codcatastral'],
                    'amount' => (string) $year['valor'],
                ];
            }, $years),
        ];
    }

    private function insertReceipt(int $paymentId, string $concept, string $account, int $total, string $collectedVia): int
    {
        $year = date('Y');
        $user = $_SESSION['nickusu'] ?? '';
        $collected = $collectedVia === 'bank' ? 'banco' : 'caja';
        $value = Cents::toString($total);
        $stmt = $this->con->prepare(
            "INSERT INTO tesoreciboscaja (id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado,
                tipo, descripcion, usuario, tipo_mov)
             VALUES (0, NOW(), ?, ?, ?, '', ?, ?, 'S', 1, ?, ?, ?)"
        );
        $movementType = ContabilizacionReciboCaja::MOVEMENT_TYPE;
        $stmt->bind_param('sissssss', $year, $paymentId, $collected, $account, $value, $concept, $user, $movementType);
        $stmt->execute();
        $receiptId = (int) $this->con->insert_id;
        (new OrigenRecibo(OrigenRecibo::AGREEMENT_PAYMENT, (string) $paymentId))->save($this->con, $receiptId);

        $movement = self::PAYMENT_MOVEMENT;
        mysqli_query(
            $this->con,
            "UPDATE tesoabono SET recibo = $receiptId WHERE id_abono = $paymentId AND tipomovimiento = '$movement'"
        );

        return $receiptId;
    }

    /**
     * @return array{description: string, amount: float}
     */
    private function annulReceipt(int $receiptId): array
    {
        mysqli_query($this->con, "UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = $receiptId");
        $result = mysqli_query($this->con, "SELECT descripcion, valor FROM tesoreciboscaja WHERE id_recibos = $receiptId");
        $row = ($result ? $result->fetch_assoc() : null) ?: ['descripcion' => '', 'valor' => 0];

        return ['description' => (string) $row['descripcion'], 'amount' => (float) $row['valor']];
    }

    /**
     * Writes the receipt's voucher (comprobante type 5, numbered as the
     * receipt, dated today), budget lines and receipt details, as built by
     * ContabilizacionReciboCaja::buildEntries(). The receipt keeps its voucher's
     * id.
     *
     * @param array<string, mixed> $entries
     */
    private function recordReceiptVoucher(int $receiptId, string $concept, string $thirdParty, array $entries, WriteGuard $guard): void
    {
        $lines = array_map(
            fn (array $line): ComprobanteLine => ComprobanteLine::ofCents(
                (string) $line['account'],
                $thirdParty,
                ContabilizacionReciboCaja::COST_CENTER,
                (string) $line['description'],
                $line['debit'],
                $line['credit']
            ),
            $entries['lines']
        );
        $voucherId = (new ComprobanteStore($this->con))
            ->create(ContabilizacionReciboCaja::VOUCHER_TYPE, $receiptId, date('Y-m-d'), $concept, $lines, CabeceraTotals::DebitCredit, $guard)
            ->headerId;
        mysqli_query($this->con, "UPDATE tesoreciboscaja SET id_comp = $voucherId WHERE id_recibos = $receiptId");

        $budget = $this->con->prepare(
            "INSERT INTO pptorecibocajappto (cuenta, idrecibo, valor, vigencia, tipo, ingreso, fuente, productoservicio,
                seccion_presupuestal, medio_pago, vigencia_gasto)
             VALUES (?, ?, ?, ?, 'N', ?, ?, '', '16', 'CSF', '1')"
        );

        foreach ($entries['budget'] as $line) {
            $budgetYear = (string) $line['fiscal_year'];
            $value = Cents::toString($line['amount']);
            $budget->bind_param('sissss', $line['account'], $receiptId, $value, $budgetYear, $line['income_code'], $line['source']);
            $budget->execute();
        }

        $detail = $this->con->prepare("INSERT INTO tesoreciboscaja_det (id_recibos, ingreso, valor, estado) VALUES (?, ?, ?, 'S')");

        foreach ($entries['receipt_details'] as $receiptDetail) {
            $value = Cents::toString($receiptDetail['amount']);
            $detail->bind_param('iss', $receiptId, $receiptDetail['income_code'], $value);
            $detail->execute();
        }
    }

    /**
     * Reverses a receipt's voucher with its opposite (type 2005, same number,
     * dated today), so the receipt is undone exactly whatever rules or
     * amounts produced it. Its budget lines stay, as those of any annulled receipt.
     */
    private function reverseReceiptVoucher(int $receiptId, string $concept, WriteGuard $guard): void
    {
        (new ComprobanteStore($this->con))->addReversal(
            new ComprobanteKey(ContabilizacionReciboCaja::VOUCHER_TYPE, $receiptId),
            date('Y-m-d'),
            $concept,
            CabeceraTotals::DebitCredit,
            $guard
        );
    }

    /**
     * The payment's own voucher (type 34): the money collected enters the
     * bank or cash account against the bridge account. A reversal (type 2034,
     * the reversal's number) books the opposite lines; the payment's voucher
     * stays as it was.
     *
     * @param array<string, mixed> $voucher number, type, concept, amount, debit_account,
     *                                      bridge_account and third_party
     */
    private function recordPaymentVoucher(array $voucher, string $date, bool $isReversal, WriteGuard $guard): void
    {
        $amount = (float) $voucher['amount'];
        $costCenter = ContabilizacionReciboCaja::COST_CENTER;
        $lines = [];

        // A payment debits the collecting account and credits the bridge; a reversal does the opposite.
        foreach ([[$voucher['debit_account'], true], [$voucher['bridge_account'], false]] as [$account, $isDebitLine]) {
            $isDebit = $isDebitLine !== $isReversal;
            $lines[] = ComprobanteLine::of(
                (string) $account,
                (string) $voucher['third_party'],
                $costCenter,
                (string) $voucher['concept'],
                $isDebit ? $amount : 0.0,
                $isDebit ? 0.0 : $amount
            );
        }

        (new ComprobanteStore($this->con))->create(
            (int) $voucher['type'],
            (int) $voucher['number'],
            $date,
            (string) $voucher['concept'],
            $lines,
            CabeceraTotals::Full,
            $guard
        );
    }
}
