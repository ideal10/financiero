<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreResultados;

use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;

/**
 * Saves a closing voucher as the legacy Cierre de Resultados page did: type
 * 13, the next number after the highest type 13 voucher, dated December 31
 * of the fiscal year, with zero totals and every line active. It is written
 * through ComprobanteStore, so unlike the legacy page the number is taken under
 * a lock, the user's period must be open, the lines must balance and a
 * voucher without lines is not saved. Nothing checks whether the year was
 * already closed (the legacy page did not).
 */
final class CierreResultadosRecorder
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  list<CierreResultadosLine>  $lines
     * @return int the voucher number
     *
     * @throws InvalidComprobanteWrite when the store refuses the voucher
     */
    public function record(ComprobanteCierreResultados $voucher, CierreResultadosCriteria $criteria, array $lines, WriteGuard $guard): int
    {
        $description = $voucher->lineDescription($criteria->fiscalYear);

        return (new ComprobanteStore($this->connection))->create(
            ComprobanteCierreResultados::TYPE,
            null,
            $criteria->lastDay(),
            $voucher->concept($criteria->fiscalYear),
            array_map(fn (CierreResultadosLine $line): ComprobanteLine => ComprobanteLine::of($line->account, $line->thirdParty, $line->costCenter, $description, $line->debit, $line->credit), $lines),
            CabeceraTotals::Zero,
            $guard,
        )->key->number;
    }
}
