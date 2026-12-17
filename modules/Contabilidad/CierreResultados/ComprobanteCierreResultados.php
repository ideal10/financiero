<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreResultados;

/**
 * The two closing vouchers (type 13) the screen saves, with the concept and
 * line description the legacy screen gave each.
 */
enum ComprobanteCierreResultados: string
{
    /** Cerrar Cuentas: classes 4, 5 and 6 into the closing account. */
    case Closing = 'closing';

    /** Trasladar Resultado: the closing account into surplus or deficit. */
    case Transfer = 'transfer';

    public const int TYPE = 13;

    public function concept(string $fiscalYear): string
    {
        return match ($this) {
            self::Closing => "CIERRE DE CUENTAS DE RESULTADOS VIGENCIA {$fiscalYear}",
            self::Transfer => "TRASLADO DE SALDOS DE CUENTAS DE UTILIDAD-PERDIDA VIGENCIA {$fiscalYear}",
        };
    }

    public function lineDescription(string $fiscalYear): string
    {
        return match ($this) {
            self::Closing => "CIERRE DE CUENTAS DE RESULTADOS VIGENCIA {$fiscalYear}",
            self::Transfer => "TRASLADO SALDO VIGENCIA {$fiscalYear}",
        };
    }
}
