<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroDiario;

use InvalidArgumentException;

/**
 * What the Libro diario covers, as its screen asks for it: one month of a
 * year, the order and whether it is summarized (Resumido).
 */
final readonly class GeneralJournalCriteria
{
    public function __construct(
        public int $year,
        public int $month,
        public GeneralJournalOrder $order = GeneralJournalOrder::ByDate,
        public bool $summarized = false,
    ) {
        if ($month < 1 || $month > 12) {
            throw new InvalidArgumentException("Not a month: {$month}");
        }
        if ($year < 1000 || $year > 9999) {
            throw new InvalidArgumentException("Not a year: {$year}");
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
}
