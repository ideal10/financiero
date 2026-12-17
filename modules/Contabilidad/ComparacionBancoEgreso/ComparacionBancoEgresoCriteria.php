<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionBancoEgreso;

use InvalidArgumentException;

/**
 * The period the Comparar valor banco - egreso neto and egreso nómina neto
 * reports cover: the treasury or payroll disbursements dated between both
 * days, inclusive.
 */
final readonly class ComparacionBancoEgresoCriteria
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
