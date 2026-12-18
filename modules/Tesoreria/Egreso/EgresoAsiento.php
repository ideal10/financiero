<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use Modules\Contabilidad\Comprobante\ComprobanteLine;

/**
 * The lines of a disbursement's voucher (type 6) when withholdings were
 * accounted for on the payment order (`tesoparametros.conta_pago = 1`, every
 * known tenant), as teso-girarcheques-ccpet.php built them. For each budget
 * line of the order:
 *
 * - the net value is the line's value minus its share of the order's
 *   withholdings (generaRetenciones());
 * - a debit of the net value to the account the order credited for the line
 *   (`tesoordenpago_cuenta.cuenta_cred`), described "Pago <budget account name>";
 * - a credit of the same value to the bank or cash account (rounded to
 *   cents) or the payment medium's account (not rounded), described
 *   "Pago Banco <budget account name>", carrying the cheque or transfer number.
 *
 * Both lines are for the order's beneficiary, in the cost center of the
 * line's budget section; a line whose net value is not positive gets none.
 */
final readonly class EgresoAsiento
{
    public function __construct(private bool $roundsToThousands = false)
    {
    }

    /**
     * @return list<ComprobanteLine>
     */
    public function lines(OrdenPorPagar $order, FormaPago $payment): array
    {
        $lines = [];
        foreach ($order->lines as $line) {
            $net = $line->value - $this->withholdingShare($order, $line->value);
            if ($net <= 0) {
                continue;
            }
            $lines[] = ComprobanteLine::of($line->debitAccount, $order->thirdParty, $line->costCenter, 'Pago '.$line->accountName, $net, 0.0);
            $credit = $payment->type === FormaPago::MEDIUM ? $net : round($net, 2);
            $lines[] = ComprobanteLine::of($payment->account, $order->thirdParty, $line->costCenter, 'Pago Banco '.$line->accountName, 0.0, $credit, ['cheque' => $payment->document]);
        }

        return $lines;
    }

    /**
     * generaRetenciones(): the part of the order's withholdings that falls on
     * a line of $value. Every withholding row of the order counts, whatever
     * its state. For each line of the withholding's definition, highest
     * percentage first, while it and the line before it add up to 100 or
     * less: a VAT withholding takes its whole value in proportion to the
     * line (once per definition line, a legacy quirk kept), any other its
     * line's percentage of it, rounded to pesos; with `redondeo_miles` each
     * part is rounded to thousands.
     */
    public function withholdingShare(OrdenPorPagar $order, float $value): float
    {
        $share = $value / $order->orderValue;
        $total = 0.0;
        foreach ($order->withholdings as $withholding) {
            $previous = null;
            foreach ($withholding->splits as $split) {
                $percentage = $previous === null ? $split : $previous + $split;
                $previous = $split;
                if ($percentage > 100) {
                    continue;
                }
                $part = $withholding->isVat
                    ? round($share * $withholding->value, 2)
                    : round($share * (($split / 100) * $withholding->value), 0);
                $total += $this->roundsToThousands ? round($part, -3) : $part;
            }
        }

        return $total;
    }
}
