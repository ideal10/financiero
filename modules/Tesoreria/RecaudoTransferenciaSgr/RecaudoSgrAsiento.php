<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferenciaSgr;

use Modules\Contabilidad\Comprobante\ComprobanteLine;

/**
 * The lines of the type 46 voucher of an SGR transfer collection, as
 * teso-recaudotransferenciasgr.php built them: only the discounts are
 * recorded (the income lines are not), each with four lines on the
 * collection's contributor and cost center, detail "Descuento . <code -
 * name>" (with the stray " . " of the legacy page):
 *
 *     debit   the bank's accounting account
 *     credit  the withholding's RE account
 *     debit   the withholding's SR account
 *     credit  the payment source's account
 *
 * Una retención con varias líneas para el destino pone esas cuatro líneas por
 * cada una, con la parte que le toca según su porcentaje.
 *
 * so the voucher's debits and credits are both twice the discounts. A
 * collection without discounts has no lines and no voucher.
 */
final class RecaudoSgrAsiento
{
    /**
     * @param  list<array{label: string, parts: list<array{value: float, cause_account: string, sgr_account: string}>}>  $discounts
     * @return list<ComprobanteLine>
     */
    public static function lines(string $bankAccount, string $sourceAccount, string $thirdParty, string $costCenter, array $discounts): array
    {
        $lines = [];
        foreach ($discounts as $discount) {
            $detail = 'Descuento . '.$discount['label'];
            foreach ($discount['parts'] as ['value' => $value, 'cause_account' => $causeAccount, 'sgr_account' => $sgrAccount]) {
                $lines[] = ComprobanteLine::of($bankAccount, $thirdParty, $costCenter, $detail, $value, 0.0);
                $lines[] = ComprobanteLine::of($causeAccount, $thirdParty, $costCenter, $detail, 0.0, $value);
                $lines[] = ComprobanteLine::of($sgrAccount, $thirdParty, $costCenter, $detail, $value, 0.0);
                $lines[] = ComprobanteLine::of($sourceAccount, $thirdParty, $costCenter, $detail, 0.0, $value);
            }
        }

        return $lines;
    }
}
