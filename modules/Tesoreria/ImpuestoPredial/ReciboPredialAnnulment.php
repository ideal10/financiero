<?php

namespace Modules\Tesoreria\ImpuestoPredial;

use AMS\ApiException;
use AMS\PropertyTax;
use App\Query;
use mysqli;

/**
 * Annulment of property tax cash receipts (tesoreciboscaja tipo '1'), shared by
 * every screen that annuls one (Anular recibo de caja through
 * Modules\Tesoreria\ReciboCaja\ReciboCajaAnnulment,
 * teso-buscarecibocaja.php, cont-buscarecibocaja-reflejar.php).
 *
 * AMS is the authority for whether an invoice is paid, so it is told first;
 * callers only touch local state (vouchers, budget, mirror rows, the receipt)
 * once reverseInAms() returns null.
 *
 * $receipt is a tesoreciboscaja row fetched with mysqli_fetch_row():
 * [0] id_recibos, [4] id_recaudo, [10] tipo.
 */
class ReciboPredialAnnulment
{
    /** `tesoabono.tipomovimiento` of a payment to an agreement (AbonoAcuerdoService). */
    public const string AGREEMENT_PAYMENT_MOVEMENT = '201';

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
     * The gen-1 agreement (tesoacuerdopredial.idacuerdo) a receipt paid an
     * installment of, or null when the receipt paid an invoice. For agreement
     * receipts id_recaudo is not an invoice consecutive.
     */
    public function agreementOf(int $receiptId): ?int
    {
        $result = mysqli_query(
            $this->con,
            "SELECT idacuerdo FROM tesoacuerdopredial WHERE FIND_IN_SET('$receiptId', recibo) > 0 LIMIT 1"
        );
        $row = $result ? mysqli_fetch_row($result) : null;

        return $row ? (int) $row[0] : null;
    }

    /**
     * Whether a receipt is of a payment to an agreement, registered here
     * (`tesoabono`) or in AMS (api/agreement-payment-voucher.php). Its
     * id_recaudo is the number of that payment, which an unrelated invoice may
     * also have, so it is only undone by reversing the payment.
     */
    public function isAgreementPayment(int $receiptId): bool
    {
        if (Query::select($this->con, 'SELECT 1 FROM tesoabono WHERE recibo = ? AND tipomovimiento = ? LIMIT 1', [(string) $receiptId, self::AGREEMENT_PAYMENT_MOVEMENT]) !== []) {
            return true;
        }

        // The endpoint creates its table with the first payment. id_recibos is a JSON list of numbers.
        return Query::select($this->con, "SHOW TABLES LIKE 'ams_agreement_payment_vouchers'") !== []
            && Query::select($this->con, "SELECT 1 FROM ams_agreement_payment_vouchers WHERE FIND_IN_SET(?, REPLACE(TRIM(BOTH '[' FROM TRIM(BOTH ']' FROM id_recibos)), ' ', '')) > 0 LIMIT 1", [(string) $receiptId]) !== [];
    }

    /**
     * Reverses the AMS payment receipt of the invoice a property tax receipt paid.
     * Returns null when the annulment may continue, or the message to show
     * when AMS refused it. Agreement receipts and non-property-tax receipts are not
     * AMS invoice payments and pass through, except those of a payment to an
     * agreement, which are refused. The returned message is shown to
     * financiero staff, so it is in Spanish.
     *
     * @param array<int, mixed> $receipt
     */
    public function reverseInAms(array $receipt): ?string
    {
        if ((string) $receipt[10] !== '1' || $this->agreementOf((int) $receipt[0]) !== null) {
            return null;
        }

        if ($this->isAgreementPayment((int) $receipt[0])) {
            return "El recibo {$receipt[0]} es de un abono a un acuerdo de pago de predial: se anula reversando el abono.";
        }

        try {
            $this->ams()->reverseInvoicePaymentIfRecorded((int) $receipt[4]);
        } catch (ApiException $e) {
            return 'No se pudo reversar el pago en AMS, intente de nuevo.';
        }

        return null;
    }

    /**
     * Reopens what an annulled property tax receipt had paid in financiero's
     * local mirror: a gen-1 agreement installment, or the mirrored invoice
     * (tesoliquidapredial.estado 'S') and its fiscal years
     * (tesoprediosavaluos.pago 'N'), matching what AMS's liquidation-state sync
     * writes for a reopened invoice. Goes away with the mirror at the cutover.
     *
     * @param array<int, mixed> $receipt
     */
    public function reopenLocally(array $receipt): void
    {
        if ((string) $receipt[10] !== '1') {
            return;
        }

        $agreementId = $this->agreementOf((int) $receipt[0]);

        if ($agreementId !== null) {
            mysqli_query(
                $this->con,
                "UPDATE tesoacuerdopredial SET cuota_pagada = cuota_pagada - 1, abono = abono - (valor_pago / cuotas)
                 WHERE idacuerdo = '$agreementId'"
            );

            return;
        }

        $invoiceConsecutive = (int) $receipt[4];
        mysqli_query($this->con, "UPDATE tesoliquidapredial SET estado = 'S' WHERE idpredial = $invoiceConsecutive");

        $result = mysqli_query($this->con, "SELECT codigocatastral FROM tesoliquidapredial WHERE idpredial = $invoiceConsecutive");
        $liquidation = $result ? mysqli_fetch_row($result) : null;

        if (! $liquidation) {
            return;
        }

        $fiscalYears = mysqli_query($this->con, "SELECT vigliquidada FROM tesoliquidapredial_det WHERE idpredial = $invoiceConsecutive");

        while ($fiscalYear = mysqli_fetch_row($fiscalYears)) {
            mysqli_query(
                $this->con,
                "UPDATE tesoprediosavaluos SET pago = 'N' WHERE codigocatastral = '$liquidation[0]' AND vigencia = '$fiscalYear[0]'"
            );
        }
    }

    private function ams(): PropertyTax
    {
        if ($this->ams === null) {
            $this->ams = new PropertyTax();
        }

        return $this->ams;
    }
}
