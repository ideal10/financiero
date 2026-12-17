<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarTerceroCuenta;

use InvalidArgumentException;

/**
 * What the Auxiliar por Tercero x Cuenta report covers, as its screen asks
 * for it. The accounts are compared as text, as the legacy BETWEEN did.
 */
final readonly class AuxiliarTerceroCuentaCriteria
{
    /**
     * @param  string  $accountFrom  also decides whether the opening vouchers count (see ThirdPartyLedgerCalculator)
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  string  $thirdParty  matched anywhere in the document in the period, exactly in the opening balance
     * @param  string  $costCenter  blank for all of them; matched anywhere in the code, as the legacy LIKE did
     */
    public function __construct(
        public string $accountFrom,
        public string $accountTo,
        public string $dateFrom,
        public string $dateTo,
        public string $thirdParty = '',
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
     * January 1 of the period's first year.
     */
    public function yearStart(): string
    {
        return substr($this->dateFrom, 0, 4).'-01-01';
    }
}
