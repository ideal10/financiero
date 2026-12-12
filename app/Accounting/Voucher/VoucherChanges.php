<?php

declare(strict_types=1);

namespace App\Accounting\Voucher;

use App\Accounting\ClosedPeriod;
use mysqli;

/**
 * Saves or annuls a voucher from the voucher search screen once the stored
 * voucher passes VoucherChangeRules and the user may change documents of
 * its stored date, and, when saving, of the new one: a voucher of a closed
 * period can neither be moved out of it nor into it.
 */
final class VoucherChanges
{
    public const string CLOSED_PERIOD = 'Fecha de comprobante se encuentra bloqueada!';

    private readonly VoucherRepository $vouchers;

    public function __construct(private readonly mysqli $connection)
    {
        $this->vouchers = new VoucherRepository($connection);
    }

    /**
     * Replaces the voucher's lines, date and concept.
     *
     * @param  list<VoucherLine>  $lines
     * @return string|null why it was not saved, null when it was
     */
    public function update(string $user, string $type, string $number, string $date, string $concept, array $lines): ?string
    {
        $stored = $this->stored($type, $number);
        $error = VoucherChangeRules::updateError(
            $stored,
            $this->vouchers->fixedFlag($type),
            $stored !== null && $this->vouchers->reversal($type, $stored->number) !== null,
            $date,
            $concept,
            $lines,
        ) ?? $this->closedPeriodError($user, [$stored->date, $date]);
        if ($error !== null) {
            return $error;
        }

        (new VoucherEditor($this->connection))->update($type, $number, $date, $concept, $lines);

        return null;
    }

    /**
     * Marks the voucher annulled.
     *
     * @return string|null why it was not annulled, null when it was
     */
    public function annul(string $user, string $type, string $number): ?string
    {
        $stored = $this->stored($type, $number);
        $error = VoucherChangeRules::annulError($stored, $this->vouchers->fixedFlag($type))
            ?? $this->closedPeriodError($user, [$stored->date]);
        if ($error !== null) {
            return $error;
        }

        (new VoucherEditor($this->connection))->annul($type, $number);

        return null;
    }

    /**
     * The voucher being changed; never the last one of the type, as an empty
     * number would read.
     */
    private function stored(string $type, string $number): ?VoucherHeader
    {
        return $number === '' ? null : $this->vouchers->header($type, $number);
    }

    /**
     * @param  list<string>  $dates
     */
    private function closedPeriodError(string $user, array $dates): ?string
    {
        $period = new ClosedPeriod($this->connection);
        foreach ($dates as $date) {
            if (! $period->isOpenFor($user, $date)) {
                return self::CLOSED_PERIOD;
            }
        }

        return null;
    }
}
