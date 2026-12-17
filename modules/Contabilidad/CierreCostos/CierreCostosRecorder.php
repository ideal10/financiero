<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreCostos;

use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;

/**
 * Saves a cost closing voucher as the legacy Cierre de Costos page did:
 * type 31, the next number after the highest type 31 voucher, dated on the
 * last day of the month, with zero totals and every line active, with the
 * fiscal year. It is written through ComprobanteStore, so unlike the legacy page
 * the number is taken under a lock, the user's period must be open, the
 * lines must balance and a voucher without lines is not saved. Nothing
 * checks whether the month was already closed (the legacy page did not).
 */
final class CierreCostosRecorder
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  list<CierreCostosLine>  $lines
     * @return int the voucher number
     *
     * @throws InvalidComprobanteWrite when the store refuses the voucher
     */
    public function record(ComprobanteCierreCostos $voucher, CierreCostosCriteria $criteria, array $lines, WriteGuard $guard): int
    {
        $description = $voucher->lineDescription($criteria);

        return (new ComprobanteStore($this->connection))->create(
            ComprobanteCierreCostos::TYPE,
            null,
            $criteria->lastDay(),
            $voucher->concept($criteria),
            array_map(fn (CierreCostosLine $line): ComprobanteLine => ComprobanteLine::of($line->account, $line->thirdParty, $line->costCenter, $description, $line->debit, $line->credit), $lines),
            CabeceraTotals::Zero,
            $guard,
        )->key->number;
    }
}
