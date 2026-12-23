<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use Illuminate\Database\Connection;
use Modules\Tesoreria\IngresosInternos\RubroLiquidacion;

/**
 * Las filas de AfectacionIngreso para la pantalla, con el código y el nombre
 * de su rubro. Las que no tienen cuenta presupuestal salen con el rubro vacío.
 */
final readonly class RubrosIngreso
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  list<array{income: string, income_name: string, account: string, value: string, year: string, source: string, product: string, section: string, medium: string, expenseValidity: int}>  $budget  ver AfectacionIngreso::rows() y stored()
     * @return list<array{income: string, income_name: string, rubro: string, rubro_name: string, source: string, source_name: string, value: float}>
     */
    public function rows(array $budget): array
    {
        return array_map(
            static fn (array $row, array $rubro): array => ['income' => $row['income'], 'income_name' => $row['income_name']] + ($row['account'] === '' ? ['rubro' => '', 'rubro_name' => ''] : []) + $rubro,
            $budget,
            $budget === [] ? [] : (new RubroLiquidacion($this->db))->budget($budget),
        );
    }
}
