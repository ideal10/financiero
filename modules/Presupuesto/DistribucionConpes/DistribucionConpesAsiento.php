<?php

declare(strict_types=1);

namespace Modules\Presupuesto\DistribucionConpes;

use Modules\Contabilidad\Comprobante\ComprobanteLine;

/**
 * Las líneas del comprobante tipo 24 (CAUSACION CONPES) de una distribución,
 * como las armaba el botón Guardar de ccp-distribucionconpes.php: por cada
 * línea y cada cuenta del concepto de su ingreso, el valor por el porcentaje,
 * con el tercero y el centro de costo de la línea y el detalle
 * "CONPES <ingreso>". Al aumentar (A) se debita la cuenta marcada en débito;
 * al disminuir (D), la marcada en crédito; las demás se acreditan.
 */
final class DistribucionConpesAsiento
{
    /**
     * @param  list<LineaDistribucionConpes>  $lines
     * @return list<ComprobanteLine>
     */
    public static function lines(array $lines): array
    {
        $voucher = [];
        foreach ($lines as $line) {
            foreach ($line->accounts as $account) {
                $value = $line->value * ($account->percentage / 100);
                $debit = $account->debitsOn($line->movement) ? $value : 0.0;
                $voucher[] = ComprobanteLine::of($account->account, $line->thirdParty, $line->costCenter, 'CONPES '.$line->incomeLabel, $debit, $value - $debit);
            }
        }

        return $voucher;
    }
}
