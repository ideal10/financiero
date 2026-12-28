<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Reporte;

/**
 * The report of a format in a year, ready to show: only its visible columns.
 */
final readonly class ExogenaReport
{
    /**
     * @param  list<array{name: string, amount: bool}>  $columns
     * @param  list<list<string|float>>  $rows  one cell per column
     */
    public function __construct(public string $format, public int $year, public array $columns, public array $rows)
    {
    }

    /**
     * The sum of each amount column; null for the others.
     *
     * @return list<float|null>
     */
    public function totals(): array
    {
        return array_map(
            fn (array $column, int $index): ?float => $column['amount'] ? round(array_sum(array_column($this->rows, $index)), 2) : null,
            $this->columns,
            array_keys($this->columns),
        );
    }
}
