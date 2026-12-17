<?php

namespace Modules\Tesoreria\ImpuestoPredial;

use AMS\ApiException;
use AMS\PropertyTax;
use mysqli;

/**
 * Annulment of property tax cash receipts (tesoreciboscaja tipo '1'), shared by
 * every screen that annuls one (Anular recibo de caja through
 * Modules\Tesoreria\ReciboCaja\Anulacion\ReciboCajaAnnulment,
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
     * Reverses the AMS payment receipt of the invoice a property tax receipt paid.
     * Returns null when the annulment may continue, or the message to show
     * when AMS refused it. Agreement receipts and non-property-tax receipts are not
     * AMS invoice payments and pass through. The returned message is shown to
     * financiero staff, so it is in Spanish.
     *
     * @param array<int, mixed> $receipt
     */
    public function reverseInAms(array $receipt): ?string
    {
        if ((string) $receipt[10] !== '1' || $this->agreementOf((int) $receipt[0]) !== null) {
            return null;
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
