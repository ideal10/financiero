<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

use InvalidArgumentException;

/**
 * The period the Informe Conciliación report covers. The reconciliation and
 * the bank statement are looked up by exactly these two dates, so the screen
 * proposes the first and the last day of a month.
 */
final readonly class ConciliacionBancariaCriteria
{
    /**
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
    ) {
        foreach ([$dateFrom, $dateTo] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
                throw new InvalidArgumentException("Not a Y-m-d date: {$date}");
            }
        }
    }
}
