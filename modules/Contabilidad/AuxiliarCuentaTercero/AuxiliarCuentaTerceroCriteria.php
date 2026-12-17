<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuentaTercero;

use InvalidArgumentException;

/**
 * What the Auxiliar por Cuenta / Tercero report covers, as its screen asks
 * for it. The accounts are compared as text, as the legacy BETWEEN did, so a
 * blank first account starts the range at the beginning of the chart.
 */
final readonly class AuxiliarCuentaTerceroCriteria
{
    /**
     * @param  string  $accountFrom  also decides the opening voucher type (see ThirdPartyBalanceCalculator)
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  string  $thirdParty  blank for all of them; matched anywhere in the document, as the legacy LIKE did
     * @param  string  $costCenter  blank for all of them; matched anywhere in the code, as the legacy LIKE did
     * @param  bool  $consolidated  whether the consolidation vouchers (type 19) count
     */
    public function __construct(
        public string $accountFrom,
        public string $accountTo,
        public string $dateFrom,
        public string $dateTo,
        public string $thirdParty = '',
        public string $costCenter = '',
        public bool $consolidated = false,
    ) {
        foreach ([$dateFrom, $dateTo] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
                throw new InvalidArgumentException("Not a Y-m-d date: {$date}");
            }
        }
    }

    /**
     * The day before the period, the last day the opening balance covers.
     */
    public function dayBefore(): string
    {
        return date('Y-m-d', (int) strtotime($this->dateFrom.' -1 day'));
    }

    /**
     * January 1 of the period's first year.
     */
    public function yearStart(): string
    {
        return substr($this->dateFrom, 0, 4).'-01-01';
    }
}
