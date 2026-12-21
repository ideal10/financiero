<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

use Modules\Contabilidad\Comprobante\ComprobanteLine;

/**
 * The lines of the type 14 voucher of one income line of a transfer
 * collection, as RecaudosModel::insertReciboDet() built them: for each row of
 * the income's concept that is a debit row of a normal account (`debito = 'S'`,
 * `tipocuenta = 'N'`) two lines on the settlement's contributor and the line's
 * cost center, detail "Ingreso <NAME>" (strtoupper(), which only changes ASCII
 * letters):
 *
 *     credit  the concept's account
 *     debit   the account the money was collected in (bank or medium)
 *
 * The value is the line's decimal text read as a number, as the legacy page
 * read the one the browser sent back.
 */
final class RecaudoTransferenciaAsiento
{
    /**
     * @param  list<array<string, mixed>>  $conceptRows  `conceptoscontables_det` rows (see ConceptoCuentaQuery)
     * @return list<ComprobanteLine>
     */
    public static function lines(string $collectedInAccount, string $thirdParty, string $costCenter, string $incomeName, string $value, array $conceptRows): array
    {
        $detail = 'Ingreso '.strtoupper($incomeName);
        $lines = [];
        foreach ($conceptRows as $row) {
            if (($row['debito'] ?? '') !== 'S' || ($row['tipocuenta'] ?? '') !== 'N') {
                continue;
            }
            $lines[] = ComprobanteLine::of((string) $row['cuenta'], $thirdParty, $costCenter, $detail, 0.0, (float) $value);
            $lines[] = ComprobanteLine::of($collectedInAccount, $thirdParty, $costCenter, $detail, (float) $value, 0.0);
        }

        return $lines;
    }
}
