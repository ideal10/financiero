<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroMayor;

use InvalidArgumentException;

/**
 * What the Libro mayor y balances covers, as its screen asks for it: the
 * account level, one month of a year, the cost center and the Consolidado
 * and Cierre options.
 */
final readonly class GeneralLedgerCriteria
{
    /**
     * @param  int  $level  the `nivelesctas.id_nivel` the accounts are grouped at
     * @param  int  $year  the year of the month
     * @param  int  $month  1 to 12
     * @param  string  $costCenter  a `centrocosto.id_cc`, matched anywhere in the line's cost center; blank for all
     * @param  bool  $consolidated  whether the cost centers of other entities count (the cost center is then ignored)
     * @param  bool  $includeClosing  whether the closing vouchers (type 13) of the month count
     */
    public function __construct(
        public int $level,
        public int $year,
        public int $month,
        public string $costCenter = '',
        public bool $consolidated = false,
        public bool $includeClosing = false,
    ) {
        if ($month < 1 || $month > 12) {
            throw new InvalidArgumentException("Not a month: {$month}");
        }
        if ($year < 1000 || $year > 9999) {
            throw new InvalidArgumentException("Not a year: {$year}");
        }
        if ($costCenter !== '' && preg_match('/^[A-Za-z0-9]+$/', $costCenter) !== 1) {
            throw new InvalidArgumentException("Not a cost center: {$costCenter}");
        }
    }

    /**
     * The first day of the month, Y-m-d.
     */
    public function dateFrom(): string
    {
        return sprintf('%04d-%02d-01', $this->year, $this->month);
    }

    /**
     * The last day of the month, Y-m-d.
     */
    public function dateTo(): string
    {
        return date('Y-m-t', (int) strtotime($this->dateFrom()));
    }

    /**
     * The day before the month, the last day the opening balance covers.
     */
    public function dayBefore(): string
    {
        return date('Y-m-d', (int) strtotime($this->dateFrom().' -1 day'));
    }

    /**
     * The cost center the report filters by: none when consolidated, as the
     * legacy screen cleared it then.
     */
    public function costCenterFilter(): string
    {
        return $this->consolidated ? '' : $this->costCenter;
    }
}
