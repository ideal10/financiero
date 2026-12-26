<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

use Modules\Contabilidad\Comprobante\ComprobanteLine;

/**
 * Las líneas del comprobante tipo 9 de una nota: por cada movimiento, primero
 * la cuenta del banco y luego la del concepto, las dos con el banco como
 * tercero, el centro de costo de la línea y el detalle "Nota bancaria G - 01".
 * Un gasto (tipo G) debita el concepto y acredita el banco; un ingreso, al revés.
 */
final class NotaBancariaAsiento
{
    /**
     * @param  list<LineaNotaBancaria>  $lines
     * @return list<ComprobanteLine>
     */
    public static function lines(array $lines): array
    {
        $voucher = [];
        foreach ($lines as $line) {
            $detail = 'Nota bancaria '.$line->charge->label();
            $bankDebit = $line->charge->isExpense() ? 0.0 : $line->value;
            $conceptDebit = $line->charge->isExpense() ? $line->value : 0.0;
            $thirdParty = $line->bankAccount->bank;

            $voucher[] = ComprobanteLine::of($line->bankAccount->account, $thirdParty, $line->costCenter, $detail, $bankDebit, $line->value - $bankDebit);
            $voucher[] = ComprobanteLine::of($line->charge->account, $thirdParty, $line->costCenter, $detail, $conceptDebit, $line->value - $conceptDebit);
        }

        return $voucher;
    }
}
