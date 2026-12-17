<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreCostos;

/**
 * The two cost closing vouchers (type 31) the screen saves, with the
 * concept and line description the legacy screen gave each.
 */
enum ComprobanteCierreCostos: string
{
    /** Cerrar Cuentas: the accounts to close into the closing accounts. */
    case Closing = 'closing';

    /** Trasladar Resultado: the closing accounts into the transfer accounts. */
    case Transfer = 'transfer';

    public const int TYPE = 31;

    public function concept(CierreCostosCriteria $criteria): string
    {
        return match ($this) {
            self::Closing => "CIERRE DE COSTOS VIGENCIA {$criteria->fiscalYear} {$criteria->period()}",
            self::Transfer => "CIERRE DE COSTOS TRASLADO DE SALDOS DE COSTOS DE CUENTAS VIGENCIA {$criteria->fiscalYear} {$criteria->period()}",
        };
    }

    /**
     * The closing's description has two spaces before the month, as the
     * legacy screen wrote it.
     */
    public function lineDescription(CierreCostosCriteria $criteria): string
    {
        return match ($this) {
            self::Closing => "CIERRE DE COSTOS VIGENCIA {$criteria->fiscalYear}  {$criteria->period()}",
            self::Transfer => "CIERRE DE COSTOS TRASLADO SALDO VIGENCIA {$criteria->fiscalYear} {$criteria->period()}",
        };
    }
}
