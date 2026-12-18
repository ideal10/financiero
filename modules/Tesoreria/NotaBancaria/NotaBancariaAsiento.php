<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

use Modules\Contabilidad\Comprobante\ComprobanteLine;

/**
 * The type 9 voucher lines of a bank note, as the Guardar button of
 * teso-notasbancarias_new.php built them: for each line, first the bank
 * account and then the charge's concept account, both with the bank as
 * third party, the line's cost center and the detail "Nota bancaria G - 01".
 * An expense (type G) debits the concept and credits the bank; any other
 * type debits the bank and credits the concept.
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
