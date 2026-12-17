<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TrazabilidadAlmacen;

use InvalidArgumentException;

/**
 * The period of the warehouse traceability reports: the filings (or the
 * warehouse entries) dated between both days, inclusive. The fiscal year is
 * the first day's, as the legacy pages took it.
 */
final readonly class WarehouseTraceabilityCriteria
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

    public function fiscalYear(): string
    {
        return substr($this->dateFrom, 0, 4);
    }
}
