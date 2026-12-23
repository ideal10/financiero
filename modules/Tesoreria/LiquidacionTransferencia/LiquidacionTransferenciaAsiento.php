<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LiquidacionTransferencia;

use Modules\Contabilidad\Comprobante\ComprobanteLine;

/**
 * The lines of the voucher of one income line of a settlement: type 28
 * ("Liquidación recaudo transferencia") and type 26 ("Liquidación de ingresos
 * internos", Modules\Tesoreria\IngresosInternos), as LiquidacionesModel::insertLiquidacionDet()
 * wrote them: for each accounting line of the income that is gravado, one
 * voucher line for each account of its concept (the debit row, then the credit
 * row), on the debit or the credit side by the concept, with the line's value
 * times the percentage of the accounting line, the settlement's contributor
 * and the cost center of the line's budget section.
 *
 * Kept on purpose, each with a test: the amounts are
 * `value * (percentage / 100)` in floating point, not rounded to cents (the
 * voucher store keeps up to 10 decimals); the detail is
 * "Causacion CODE Name", the code uppercased with strtoupper() and the name as
 * the income has it; a concept row that is not a debit is a credit, whatever
 * its flags say.
 */
final class LiquidacionTransferenciaAsiento
{
    private function __construct()
    {
    }

    /**
     * @param  list<array<string, mixed>>  $accounts  the concept's rows (see LiquidacionTransferenciaCatalog::conceptAccounts())
     * @return list<ComprobanteLine>
     */
    public static function lines(string $thirdParty, string $costCenter, string $incomeCode, string $incomeName, string $value, string $percentage, array $accounts): array
    {
        $amount = (float) $value * ((float) $percentage / 100);
        $detail = 'Causacion '.strtoupper($incomeCode).' '.$incomeName;

        $lines = [];
        foreach ($accounts as $account) {
            $isDebit = $account['debito'] === 'S';
            $lines[] = ComprobanteLine::of(
                (string) $account['cuenta'],
                $thirdParty,
                $costCenter,
                $detail,
                $isDebit ? $amount : 0.0,
                $isDebit ? 0.0 : $amount,
            );
        }

        return $lines;
    }
}
