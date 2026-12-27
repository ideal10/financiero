<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use Modules\Contabilidad\Comprobante\ComprobanteLine;

/**
 * Las líneas del comprobante de un egreso (tipo 6) cuando las retenciones ya se
 * contabilizaron en la obligación (`tesoparametros.conta_pago = 1`, todas las
 * entidades conocidas). Por cada rubro que se paga:
 *
 * - un débito del neto a la cuenta por pagar que causó la obligación
 *   (`tesoordenpago_cuenta.cuenta_cred`), "Pago <nombre del rubro>";
 * - un crédito igual a la cuenta del banco, de la caja o del medio de pago,
 *   "Pago Banco <nombre del rubro>", con el número del cheque o la transferencia.
 *
 * Las dos van al beneficiario, en el centro de costo de la sección del rubro;
 * un rubro cuyo neto no es positivo no lleva ninguna. El neto de cada rubro lo
 * calcula PagoOrden, también en un pago parcial.
 */
final readonly class EgresoAsiento
{
    /**
     * @return list<ComprobanteLine>
     */
    public function lines(string $thirdParty, PagoOrden $paid, FormaPago $payment): array
    {
        $lines = [];
        foreach ($paid->lines as $paidLine) {
            $line = $paidLine->line;
            $net = $paidLine->net();
            if ($net <= 0) {
                continue;
            }
            $lines[] = ComprobanteLine::of($line->debitAccount, $thirdParty, $line->costCenter, 'Pago '.$line->accountName, $net, 0.0);
            $lines[] = ComprobanteLine::of($payment->account, $thirdParty, $line->costCenter, 'Pago Banco '.$line->accountName, 0.0, $net, ['cheque' => $payment->document]);
        }

        return $lines;
    }
}
