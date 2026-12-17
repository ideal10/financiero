<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierrePredial;

use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;

/**
 * Saves the transfer voucher as the legacy Cierre Predial y Bomberil page
 * did: type 13, the next number after the highest type 13 voucher, dated
 * December 31 of the fiscal year, with zero totals and every line active. It
 * is written through ComprobanteStore, so unlike the legacy page the number is
 * taken under a lock, the user's period must be open, the lines must balance
 * and a voucher without lines is not saved. Nothing checks whether the year
 * was already transferred (the legacy page did not).
 */
final class CierrePredialRecorder
{
    public const int VOUCHER_TYPE = 13;

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  list<CierrePredialLine>  $lines
     * @return int the voucher number
     *
     * @throws InvalidComprobanteWrite when the store refuses the voucher
     */
    public function record(CierrePredialCriteria $criteria, array $lines, WriteGuard $guard): int
    {
        $description = "TRASLADO SALDO VIGENCIA {$criteria->fiscalYear}";

        return (new ComprobanteStore($this->connection))->create(
            self::VOUCHER_TYPE,
            null,
            $criteria->lastDay(),
            "TRASLADO SALDOS PREDIAL Y BOMBERIL VIGENCIA {$criteria->fiscalYear}",
            array_map(fn (CierrePredialLine $line): ComprobanteLine => ComprobanteLine::of($line->account, $line->thirdParty, $line->costCenter, $description, $line->debit, $line->credit), $lines),
            CabeceraTotals::Zero,
            $guard,
        )->key->number;
    }
}
