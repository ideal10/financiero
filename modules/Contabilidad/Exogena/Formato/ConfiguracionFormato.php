<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Formato;

/**
 * How a format is reported: its columns and the accounts of each one.
 */
final readonly class ConfiguracionFormato
{
    /** @var list<string> */
    public const array AUDIT_COLUMNS = ['Tipo', 'Detalle', 'Columna'];

    /**
     * @param  list<ColumnaFormato>  $columns  as they were saved
     * @param  list<CuentaFormato>  $accounts
     */
    public function __construct(public string $format, public array $columns, public array $accounts)
    {
    }

    /**
     * The shown columns with their limit, and the accounts with their column.
     *
     * @return list<list<string>>
     */
    public function auditRows(): array
    {
        $names = array_column(array_map(static fn (ColumnaFormato $column): array => $column->toArray(), $this->columns), 'name', 'id');

        return [
            ...array_map(
                static fn (ColumnaFormato $column): array => ['Columna visible', $column->isCalculated ? "Valor límite {$column->limit}" : 'Fija', $column->name],
                array_values(array_filter($this->columns, static fn (ColumnaFormato $column): bool => $column->isVisible)),
            ),
            ...array_map(static fn (CuentaFormato $line): array => ['Cuenta', "{$line->concept} · {$line->account}", $names[$line->column] ?? 'Sin columna'], $this->accounts),
        ];
    }
}
