<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreCostos;

use Modules\Contabilidad\Comprobante\HeaderTotals;
use Modules\Contabilidad\Comprobante\InvalidVoucherWrite;
use Modules\Contabilidad\Comprobante\VoucherLine;
use Modules\Contabilidad\Comprobante\VoucherStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;

/**
 * Saves a cost closing voucher as the legacy Cierre de Costos page did:
 * type 31, the next number after the highest type 31 voucher, dated on the
 * last day of the month, with zero totals and every line active, with the
 * fiscal year. It is written through VoucherStore, so unlike the legacy page
 * the number is taken under a lock, the user's period must be open, the
 * lines must balance and a voucher without lines is not saved. Nothing
 * checks whether the month was already closed (the legacy page did not).
 */
final class CostClosingRecorder
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  list<CostClosingLine>  $lines
     * @return int the voucher number
     *
     * @throws InvalidVoucherWrite when the store refuses the voucher
     */
    public function record(CostClosingVoucher $voucher, CostClosingCriteria $criteria, array $lines, WriteGuard $guard): int
    {
        $description = $voucher->lineDescription($criteria);

        return (new VoucherStore($this->connection))->create(
            CostClosingVoucher::TYPE,
            null,
            $criteria->lastDay(),
            $voucher->concept($criteria),
            array_map(fn (CostClosingLine $line): VoucherLine => VoucherLine::of($line->account, $line->thirdParty, $line->costCenter, $description, $line->debit, $line->credit), $lines),
            HeaderTotals::Zero,
            $guard,
        )->key->number;
    }
}
