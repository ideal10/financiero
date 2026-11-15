<?php

namespace App\Treasury\PropertyTax\Agreements;

use AMS\ApiException;
use AMS\PropertyTax;
use App\Treasury\PropertyTax\Accounting\CashReceiptAccounting;
use App\Treasury\TreasuryParameters;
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
 * property tax rules (CashReceiptAccounting), the same ones the electronic and
 * AMS agreement receipts use.
 *
 * A payment request is:
 *   amount: float, the money collected
 *   collected_via: 'bank' or 'cash'
 *   bank_account: string, required when collected_via is 'bank'
 *   agreement: consecutive (AMS Agreement consecutive), cadastral_code,
 *     payer_identification, fiscal_year, concept, paid_amount (what earlier
 *     payments already paid) and installments (number, amount)
 *   settled_years: the fiscal years this payment settles, as year amounts
 *     (see CashReceiptAccounting)
 */
class AgreementPaymentService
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
    public function record(string $userId, array $payment, string $date): int
    {
        $parameters = TreasuryParameters::load($this->con);
        $agreement = $payment['agreement'];
        $amount = (float) $payment['amount'];
        $collectedVia = $payment['collected_via'];
        $debitAccount = $collectedVia === 'bank' ? (string) ($payment['bank_account'] ?? '') : $parameters->cashAccount;

        if ($parameters->bridgeAccount === '' || $debitAccount === '') {
            throw new Exception('Configure the bridge account (cuentapuente) and the cash account (cuentacaja) in tesoparametros.');
        }

        $settledYears = $payment['settled_years'] ?? [];
        $settledTotal = (float) array_sum(array_column($settledYears, 'total'));

        // The receipt entries are built before anything is written, so the payment can still be refused.
        $entries = null;

        if ($settledYears !== []) {
            $entries = CashReceiptAccounting::buildEntries(
                $this->con,
                (string) $agreement['cadastral_code'],
                $settledYears,
                $parameters->bridgeAccount,
                (int) date('Y')
            );
            CashReceiptAccounting::assertBalanced($entries['lines']);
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
                $this->recordReceiptVoucher($receiptId, $concept, $settledTotal, (string) $agreement['payer_identification'], $entries);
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
            ], $date, false);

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
    public function reverse(int $paymentId, string $userId, string $description, string $date): int
    {
        $payment = $this->findPayment($paymentId);

        if ($payment === null) {
            throw new Exception("Payment $paymentId does not exist or was already reversed.");
        }

        $amsPayment = $this->amsPaymentOf($payment);
        $bridgeAccount = TreasuryParameters::load($this->con)->bridgeAccount;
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
                $this->reverseReceiptVoucher($payment['receipt'], 'Reversión de ' . $receipt['description'], $receipt['amount']);
            }

            $this->recordPaymentVoucher([
                'number' => $reversalId,
                'reversed_number' => $paymentId,
                'type' => self::REVERSAL_VOUCHER_TYPE,
                'concept' => $description,
                'amount' => $payment['amount'],
                'fiscal_year' => $payment['fiscal_year'],
                'debit_account' => $payment['bank_account'],
                'bridge_account' => $bridgeAccount,
                'third_party' => $payment['third_party'],
            ], $date, true);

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
     * @param array<int, array<string, int|float|bool>> $years year amounts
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
            $total = (float) $year['total'];
            $detail->bind_param('issds', $paymentId, $fiscalYear, $cadastralCode, $total, $movement);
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

    private function insertReceipt(int $paymentId, string $concept, string $account, float $total, string $collectedVia): int
    {
        $year = date('Y');
        $user = $_SESSION['nickusu'] ?? '';
        $collected = $collectedVia === 'bank' ? 'banco' : 'caja';
        $stmt = $this->con->prepare(
            "INSERT INTO tesoreciboscaja (id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado,
                tipo, descripcion, usuario, tipo_mov)
             VALUES (0, NOW(), ?, ?, ?, '', ?, ?, 'S', 1, ?, ?, ?)"
        );
        $movementType = CashReceiptAccounting::MOVEMENT_TYPE;
        $stmt->bind_param('sissdsss', $year, $paymentId, $collected, $account, $total, $concept, $user, $movementType);
        $stmt->execute();
        $receiptId = (int) $this->con->insert_id;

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
     * Writes the receipt's voucher (comprobante type 5), budget lines and
     * receipt details, as built by CashReceiptAccounting::buildEntries().
     *
     * @param array<string, mixed> $entries
     */
    private function recordReceiptVoucher(int $receiptId, string $concept, float $total, string $thirdParty, array $entries): void
    {
        $this->insertVoucherHeader($receiptId, CashReceiptAccounting::VOUCHER_TYPE, $concept, $total);

        foreach ($entries['lines'] as $line) {
            $this->insertReceiptVoucherLine($receiptId, $line['account'], $thirdParty, $line['description'], $line['debit'], $line['credit']);
        }

        $budget = $this->con->prepare(
            "INSERT INTO pptorecibocajappto (cuenta, idrecibo, valor, vigencia, tipo, ingreso, fuente, productoservicio,
                seccion_presupuestal, medio_pago, vigencia_gasto)
             VALUES (?, ?, ?, ?, 'N', ?, ?, '', '16', 'CSF', '1')"
        );

        foreach ($entries['budget'] as $line) {
            $budgetYear = (string) $line['fiscal_year'];
            $budget->bind_param('sidsss', $line['account'], $receiptId, $line['amount'], $budgetYear, $line['income_code'], $line['source']);
            $budget->execute();
        }

        $detail = $this->con->prepare("INSERT INTO tesoreciboscaja_det (id_recibos, ingreso, valor, estado) VALUES (?, ?, ?, 'S')");

        foreach ($entries['receipt_details'] as $receiptDetail) {
            $detail->bind_param('isd', $receiptId, $receiptDetail['income_code'], $receiptDetail['amount']);
            $detail->execute();
        }
    }

    /**
     * Reverses a receipt's voucher by mirroring the lines it actually booked,
     * so the receipt is undone exactly whatever rules or amounts produced it,
     * and drops its budget lines.
     */
    private function reverseReceiptVoucher(int $receiptId, string $concept, float $total): void
    {
        $voucherId = CashReceiptAccounting::VOUCHER_TYPE . ' ' . $receiptId;
        $stmt = $this->con->prepare(
            "SELECT cuenta, tercero, detalle, valdebito, valcredito FROM comprobante_det
             WHERE id_comp = ? AND estado = '1' ORDER BY id_det ASC"
        );
        $stmt->bind_param('s', $voucherId);
        $stmt->execute();
        $lines = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $this->insertVoucherHeader($receiptId, CashReceiptAccounting::VOUCHER_TYPE, $concept, $total);

        foreach ($lines as $line) {
            $this->insertReceiptVoucherLine(
                $receiptId,
                (string) $line['cuenta'],
                (string) $line['tercero'],
                (string) $line['detalle'],
                (float) $line['valcredito'],
                (float) $line['valdebito']
            );
        }

        mysqli_query($this->con, "DELETE FROM pptorecibocajappto WHERE idrecibo = $receiptId");
    }

    /**
     * A receipt voucher's header: its total is 0 and the debit and credit
     * totals carry the amount, as the legacy abono screen wrote them.
     */
    private function insertVoucherHeader(int $number, int $type, string $concept, float $total): void
    {
        $stmt = $this->con->prepare(
            'INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado)
             VALUES (?, ?, NOW(), ?, 0, ?, ?, 0, 1)'
        );
        $stmt->bind_param('iisdd', $number, $type, $concept, $total, $total);
        $stmt->execute();
    }

    private function insertReceiptVoucherLine(
        int $receiptId,
        string $account,
        string $thirdParty,
        string $description,
        float $debit,
        float $credit
    ): void {
        $voucherType = CashReceiptAccounting::VOUCHER_TYPE;
        $voucherId = $voucherType . ' ' . $receiptId;
        $costCenter = CashReceiptAccounting::COST_CENTER;
        $year = date('Y');
        $stmt = $this->con->prepare(
            "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado,
                vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
             VALUES (?, ?, ?, ?, ?, '', ?, ?, '1', ?, ?, ?, 0, 0, '')"
        );
        $stmt->bind_param('sssssddsii', $voucherId, $account, $thirdParty, $costCenter, $description, $debit, $credit, $year, $voucherType, $receiptId);
        $stmt->execute();
    }

    /**
     * The payment's own voucher (type 34): the money collected enters the
     * bank or cash account against the bridge account. A reversal (type 2034)
     * voids the original and books the opposite lines.
     *
     * @param array<string, mixed> $voucher number, type, concept, amount, fiscal_year, debit_account,
     *                                      bridge_account, third_party and, for a reversal, reversed_number
     */
    private function recordPaymentVoucher(array $voucher, string $date, bool $isReversal): void
    {
        if ($isReversal) {
            $paymentType = self::VOUCHER_TYPE;
            $stmt = $this->con->prepare('UPDATE comprobante_cab SET estado = 0 WHERE tipo_comp = ? AND numerotipo = ?');
            $stmt->bind_param('ii', $paymentType, $voucher['reversed_number']);
            $stmt->execute();
        }

        $amount = (float) $voucher['amount'];
        $stmt = $this->con->prepare(
            'INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0, 1)'
        );
        $stmt->bind_param('iissddd', $voucher['number'], $voucher['type'], $date, $voucher['concept'], $amount, $amount, $amount);
        $stmt->execute();

        $voucherId = $voucher['type'] . ' ' . $voucher['number'];
        $costCenter = CashReceiptAccounting::COST_CENTER;
        $line = $this->con->prepare(
            "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado,
                vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
             VALUES (?, ?, ?, ?, ?, '', ?, ?, '1', ?, ?, ?, 0, 0, '')"
        );

        // A payment debits the collecting account and credits the bridge; a reversal does the opposite.
        foreach ([[$voucher['debit_account'], true], [$voucher['bridge_account'], false]] as [$account, $isDebitLine]) {
            $isDebit = $isDebitLine !== $isReversal;
            $debit = $isDebit ? $amount : 0.0;
            $credit = $isDebit ? 0.0 : $amount;
            $line->bind_param(
                'sssssddsii',
                $voucherId,
                $account,
                $voucher['third_party'],
                $costCenter,
                $voucher['concept'],
                $debit,
                $credit,
                $voucher['fiscal_year'],
                $voucher['type'],
                $voucher['number']
            );
            $line->execute();
        }
    }
}
