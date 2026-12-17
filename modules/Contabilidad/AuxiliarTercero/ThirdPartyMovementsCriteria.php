<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarTercero;

use InvalidArgumentException;

/**
 * What the Auxiliar por Tercero report covers, as its screen asks for it.
 */
final readonly class ThirdPartyMovementsCriteria
{
    /**
     * @param  string  $thirdParty  matched exactly, in the period and in the opening balance
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  string  $fiscalYear  the user's fiscal year (Modules\Contabilidad\UserFiscalYear), where the opening balance starts; blank when the user has none
     * @param  string  $costCenter  blank for all of them; matched anywhere in the code, as the legacy LIKE did
     */
    public function __construct(
        public string $thirdParty,
        public string $dateFrom,
        public string $dateTo,
        public string $fiscalYear,
        public string $costCenter = '',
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
     * January 1 of the user's fiscal year, where the opening balance starts,
     * built as the legacy screen built it (so "-01-01" for a user with none).
     */
    public function fiscalYearStart(): string
    {
        return $this->fiscalYear.'-01-01';
    }
}
