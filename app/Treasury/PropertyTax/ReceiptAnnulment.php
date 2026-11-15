<?php

namespace App\Treasury\PropertyTax;

use AMS\ApiException;
use AMS\PropertyTax;
use mysqli;

/**
 * Annulment of predial cash receipts (tesoreciboscaja tipo '1'), shared by
 * every screen that annuls one (teso-anularecibocaja.php,
 * teso-buscarecibocaja.php, cont-buscarecibocaja-reflejar.php).
 *
 * AMS is the authority for whether an invoice is paid, so it is told first;
 * callers only touch local state (vouchers, budget, mirror rows, the receipt)
 * once reverseInAms() returns null.
 *
 * $receipt is a tesoreciboscaja row fetched with mysqli_fetch_row():
 * [0] id_recibos, [4] id_recaudo, [10] tipo.
 */
class ReceiptAnnulment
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
     * installment of, or null when the receipt paid a liquidation. For
     * agreement receipts id_recaudo is not an invoice consecutive.
     */
    public function agreementOf(int $idRecibo): ?int
    {
        $result = mysqli_query(
            $this->con,
            "SELECT idacuerdo FROM tesoacuerdopredial WHERE FIND_IN_SET('$idRecibo', recibo) > 0 LIMIT 1"
        );
        $row = $result ? mysqli_fetch_row($result) : null;

        return $row ? (int) $row[0] : null;
    }

    /**
     * Reverses the AMS payment receipt of the invoice a predial receipt paid.
     * Returns null when the annulment may continue, or the message to show
     * when AMS refused it. Agreement receipts and non-predial receipts are not
     * AMS invoice payments and pass through.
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
     * Reopens what an annulled predial receipt had paid in financiero's local
     * copy: an agreement installment, or the liquidation (estado 'S') and its
     * years (tesoprediosavaluos.pago 'N'), matching what AMS's
     * liquidation-state sync writes for a reopened invoice.
     *
     * @param array<int, mixed> $receipt
     */
    public function reopenLocally(array $receipt): void
    {
        if ((string) $receipt[10] !== '1') {
            return;
        }

        $idAcuerdo = $this->agreementOf((int) $receipt[0]);

        if ($idAcuerdo !== null) {
            mysqli_query(
                $this->con,
                "UPDATE tesoacuerdopredial SET cuota_pagada = cuota_pagada - 1, abono = abono - (valor_pago / cuotas)
                 WHERE idacuerdo = '$idAcuerdo'"
            );

            return;
        }

        $idPredial = (int) $receipt[4];
        mysqli_query($this->con, "UPDATE tesoliquidapredial SET estado = 'S' WHERE idpredial = $idPredial");

        $result = mysqli_query($this->con, "SELECT codigocatastral FROM tesoliquidapredial WHERE idpredial = $idPredial");
        $liquidacion = $result ? mysqli_fetch_row($result) : null;

        if (! $liquidacion) {
            return;
        }

        $vigencias = mysqli_query($this->con, "SELECT vigliquidada FROM tesoliquidapredial_det WHERE idpredial = $idPredial");

        while ($vigencia = mysqli_fetch_row($vigencias)) {
            mysqli_query(
                $this->con,
                "UPDATE tesoprediosavaluos SET pago = 'N' WHERE codigocatastral = '$liquidacion[0]' AND vigencia = '$vigencia[0]'"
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
