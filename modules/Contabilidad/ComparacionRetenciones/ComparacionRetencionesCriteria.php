<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionRetenciones;

use InvalidArgumentException;

/**
 * The period the Comparar retenciones - contabilidad report covers: the
 * orders (the disbursements, in that mode) dated between both days,
 * inclusive. As the legacy pages did, the period filters only when both days
 * are given; with none the report covers every order, and an inverted period
 * lists nothing.
 */
final readonly class ComparacionRetencionesCriteria
{
    /**
     * @param  string|null  $dateFrom  Y-m-d
     * @param  string|null  $dateTo  Y-m-d
     */
    public function __construct(
        public ?string $dateFrom = null,
        public ?string $dateTo = null,
    ) {
        foreach ([$dateFrom, $dateTo] as $date) {
            if ($date !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
                throw new InvalidArgumentException("Not a Y-m-d date: {$date}");
            }
        }
    }

    public function isFiltered(): bool
    {
        return $this->dateFrom !== null && $this->dateTo !== null;
    }
}
