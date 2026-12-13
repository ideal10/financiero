<?php

declare(strict_types=1);

namespace App\Accounting\ResultsClosing;

use App\Accounting\Voucher\HeaderTotals;
use App\Accounting\Voucher\InvalidVoucherWrite;
use App\Accounting\Voucher\VoucherLine;
use App\Accounting\Voucher\VoucherStore;
use App\Accounting\Voucher\WriteGuard;
use mysqli;

/**
 * Saves a closing voucher as the legacy Cierre de Resultados page did: type
 * 13, the next number after the highest type 13 voucher, dated December 31
 * of the fiscal year, with zero totals and every line active. It is written
 * through VoucherStore, so unlike the legacy page the number is taken under
 * a lock, the user's period must be open, the lines must balance and a
 * voucher without lines is not saved. Nothing checks whether the year was
 * already closed (the legacy page did not).
 */
final class ResultsClosingRecorder
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  list<ResultsClosingLine>  $lines
     * @return int the voucher number
     *
     * @throws InvalidVoucherWrite when the store refuses the voucher
     */
    public function record(ResultsClosingVoucher $voucher, ResultsClosingCriteria $criteria, array $lines, WriteGuard $guard): int
    {
        $description = $voucher->lineDescription($criteria->fiscalYear);

        return (new VoucherStore($this->connection))->create(
            ResultsClosingVoucher::TYPE,
            null,
            $criteria->lastDay(),
            $voucher->concept($criteria->fiscalYear),
            array_map(fn (ResultsClosingLine $line): VoucherLine => VoucherLine::of($line->account, $line->thirdParty, $line->costCenter, $description, $line->debit, $line->credit), $lines),
            HeaderTotals::Zero,
            $guard,
        )->key->number;
    }
}
