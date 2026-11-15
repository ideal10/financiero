<?php

/**
 * Annulment of predial cash receipts (tesoreciboscaja tipo '1'), shared by
 * every screen that annuls one (teso-anularecibocaja.php,
 * teso-buscarecibocaja.php, cont-buscarecibocaja-reflejar.php).
 *
 * AMS is the authority for whether an invoice is paid, so it is told first;
 * callers only touch local state (vouchers, budget, mirror rows, the receipt)
 * once anular_recibo_predial_en_ams() returns null.
 *
 * $recibo is a tesoreciboscaja row fetched with mysqli_fetch_row():
 * [0] id_recibos, [4] id_recaudo, [10] tipo.
 */

require_once __DIR__ . '/../../../vendor/autoload.php';

use AMS\ApiException;
use AMS\PropertyTax;

if (! function_exists('recibo_predial_acuerdo')) {
    /**
     * The gen-1 agreement (tesoacuerdopredial.idacuerdo) a receipt paid an
     * installment of, or null when the receipt paid a liquidation. For
     * agreement receipts id_recaudo is not an invoice consecutive.
     */
    function recibo_predial_acuerdo(mysqli $linkbd, int $idRecibo): ?int
    {
        $result = mysqli_query($linkbd, "SELECT idacuerdo FROM tesoacuerdopredial WHERE FIND_IN_SET('$idRecibo', recibo) > 0 LIMIT 1");
        $fila = $result ? mysqli_fetch_row($result) : null;

        return $fila ? (int) $fila[0] : null;
    }
}

if (! function_exists('anular_recibo_predial_en_ams')) {
    /**
     * Reverses the AMS payment receipt of the invoice a predial receipt paid.
     * Returns null when the annulment may continue, or the message to show
     * when AMS refused it. Agreement receipts and non-predial receipts are not
     * AMS invoice payments and pass through.
     */
    function anular_recibo_predial_en_ams(mysqli $linkbd, array $recibo): ?string
    {
        if ((string) $recibo[10] !== '1' || recibo_predial_acuerdo($linkbd, (int) $recibo[0]) !== null) {
            return null;
        }

        try {
            (new PropertyTax())->reverseInvoicePaymentIfRecorded((int) $recibo[4]);
        } catch (ApiException $e) {
            return 'No se pudo reversar el pago en AMS, intente de nuevo.';
        }

        return null;
    }
}

if (! function_exists('revertir_liquidacion_recibo_predial')) {
    /**
     * Reopens what an annulled predial receipt had paid in financiero's local
     * copy: an agreement installment, or the liquidation (estado 'S') and its
     * years (tesoprediosavaluos.pago 'N'), matching what AMS's
     * liquidation-state sync writes for a reopened invoice.
     */
    function revertir_liquidacion_recibo_predial(mysqli $linkbd, array $recibo): void
    {
        if ((string) $recibo[10] !== '1') {
            return;
        }

        $idAcuerdo = recibo_predial_acuerdo($linkbd, (int) $recibo[0]);

        if ($idAcuerdo !== null) {
            mysqli_query($linkbd, "UPDATE tesoacuerdopredial SET cuota_pagada=cuota_pagada-1, abono=abono-(valor_pago/cuotas) WHERE idacuerdo = '$idAcuerdo'");

            return;
        }

        $idPredial = (int) $recibo[4];
        mysqli_query($linkbd, "UPDATE tesoliquidapredial SET estado='S' WHERE idpredial=$idPredial");

        $result = mysqli_query($linkbd, "SELECT codigocatastral FROM tesoliquidapredial WHERE idpredial=$idPredial");
        $liquidacion = $result ? mysqli_fetch_row($result) : null;

        if (! $liquidacion) {
            return;
        }

        $vigencias = mysqli_query($linkbd, "SELECT vigliquidada FROM tesoliquidapredial_det WHERE idpredial=$idPredial");

        while ($vigencia = mysqli_fetch_row($vigencias)) {
            mysqli_query($linkbd, "UPDATE tesoprediosavaluos SET pago='N' WHERE codigocatastral='$liquidacion[0]' AND vigencia='$vigencia[0]'");
        }
    }
}
