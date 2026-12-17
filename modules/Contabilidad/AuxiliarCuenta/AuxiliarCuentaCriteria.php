<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuenta;

use InvalidArgumentException;

/**
 * What an account ledger covers, as the Auxiliar por Cuenta screen asks for
 * it. The defaults are the ones the screen opens with from a link
 * (`?cod=&fec=&fec1=`): Resumido and Sin reversión checked, Consolidado
 * and Cierre not.
 */
final readonly class AuxiliarCuentaCriteria
{
    /**
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  string  $costCenter  blank for all of them; matched anywhere in the code, as the legacy LIKE did
     * @param  bool  $consolidated  whether type 19 and the other entities' cost centers count
     * @param  bool  $includeClosing  whether the closing vouchers (type 13) of the period count
     * @param  bool  $summarized  one entry per voucher instead of one per voucher line
     * @param  bool  $withoutReversals  whether documents reversed in the period are left out
     */
    public function __construct(
        public string $account,
        public string $dateFrom,
        public string $dateTo,
        public string $costCenter = '',
        public bool $consolidated = false,
        public bool $includeClosing = false,
        public bool $summarized = true,
        public bool $withoutReversals = true,
    ) {
        if ($account === '') {
            throw new InvalidArgumentException('The account is required.');
        }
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
}
