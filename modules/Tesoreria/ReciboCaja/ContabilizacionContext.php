<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

/**
 * What every voucher and budget line of a cash receipt carries: the
 * receipt's number (the voucher is "5 <number>"), its date and year (the year
 * on the screen), the taxpayer, the cash or bank account the money goes into
 * and how it was collected (caja or banco), which some descriptions name.
 */
final readonly class ContabilizacionContext
{
    public const int VOUCHER_TYPE = 5;

    public function __construct(
        public string $number,
        public string $date,
        public string $fiscalYear,
        public string $thirdParty,
        public string $debitAccount,
        public string $mode,
        public string $budgetSection,
    ) {
    }

    public function voucher(): string
    {
        return self::VOUCHER_TYPE.' '.$this->number;
    }
}
