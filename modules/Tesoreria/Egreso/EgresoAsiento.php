<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Tesoreria\RetencionPago\Reparto;

/**
 * The lines of a disbursement's voucher (type 6) when withholdings were
 * accounted for on the payment order (`tesoparametros.conta_pago = 1`, every
 * known tenant). For each budget line of the order:
 *
 * - the net value is the line's value minus its share of the order's
 *   withholdings;
 * - a debit of the net value to the account the order credited for the line
 *   (`tesoordenpago_cuenta.cuenta_cred`), described "Pago <budget account name>";
 * - a credit of the same value to the bank or cash account or the payment
 *   medium's account, described "Pago Banco <budget account name>", carrying
 *   the cheque or transfer number.
 *
 * Both lines are for the order's beneficiary, in the cost center of the
 * line's budget section; a line whose net value is not positive gets none.
 *
 * Cada retención se reparte entre los rubros con Reparto, igual que en la
 * obligación (RetencionContable): lo pagado suma el neto de la orden y cada
 * cuenta por pagar queda en cero. generaRetenciones() la repartía además por
 * las líneas de su parametrización, y una de IVA con varias líneas o los
 * redondeos (a pesos o a miles) dejaban diferencia.
 */
final readonly class EgresoAsiento
{
    /**
     * @return list<ComprobanteLine>
     */
    public function lines(OrdenPorPagar $order, FormaPago $payment): array
    {
        $withheld = $this->withheldByLine($order);
        $lines = [];
        foreach ($order->lines as $index => $line) {
            $net = round($line->value - $withheld[$index], 2);
            if ($net <= 0) {
                continue;
            }
            $lines[] = ComprobanteLine::of($line->debitAccount, $order->thirdParty, $line->costCenter, 'Pago '.$line->accountName, $net, 0.0);
            $lines[] = ComprobanteLine::of($payment->account, $order->thirdParty, $line->costCenter, 'Pago Banco '.$line->accountName, 0.0, $net, ['cheque' => $payment->document]);
        }

        return $lines;
    }

    /**
     * Lo retenido a cada rubro de la orden. Cuenta toda retención de la orden,
     * sea cual sea su estado, como generaRetenciones().
     *
     * @return list<float>
     */
    public function withheldByLine(OrdenPorPagar $order): array
    {
        $values = array_map(static fn (OrdenPorPagarLinea $line): float => $line->value, $order->lines);
        $withheld = array_map(static fn (): float => 0.0, $values);
        foreach ($order->withholdings as $withholding) {
            foreach (Reparto::of($withholding->value, $values) as $index => $share) {
                $withheld[$index] = round($withheld[$index] + $share, 2);
            }
        }

        return $withheld;
    }
}
