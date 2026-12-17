<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuentas;

use InvalidArgumentException;

/**
 * What the Auxiliar de varias cuentas report covers, as its screen asks for
 * it. The defaults are the ones the legacy screen opened with: every box
 * unchecked.
 */
final readonly class AccountRangeLedgerCriteria
{
    /**
     * @param  string  $accountFrom  compared as text, as the legacy BETWEEN did; blank for every account up to $accountTo
     * @param  string  $accountTo  compared as text: a shorter code leaves out the longer ones it starts
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  string  $costCenter  blank for all of them; matched anywhere in the code, as the legacy LIKE did
     * @param  bool  $consolidated  whether type 19 and the other entities' cost centers count
     * @param  bool  $summarized  one entry per voucher instead of one per voucher line
     * @param  bool  $withoutReversals  whether documents reversed in the period are left out
     */
    public function __construct(
        public string $accountFrom,
        public string $accountTo,
        public string $dateFrom,
        public string $dateTo,
        public string $costCenter = '',
        public bool $consolidated = false,
        public bool $summarized = false,
        public bool $withoutReversals = false,
    ) {
        foreach ([$accountFrom, $accountTo] as $account) {
            if ($account !== '' && preg_match('/^\d+$/', $account) !== 1) {
                throw new InvalidArgumentException("Not an account code: {$account}");
            }
        }
        foreach ([$dateFrom, $dateTo] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
                throw new InvalidArgumentException("Not a Y-m-d date: {$date}");
            }
        }
    }

    /**
     * The day before the period, the last day the opening balances cover.
     */
    public function dayBefore(): string
    {
        return date('Y-m-d', (int) strtotime($this->dateFrom.' -1 day'));
    }
}
