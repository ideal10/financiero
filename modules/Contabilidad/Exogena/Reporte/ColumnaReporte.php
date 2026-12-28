<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Reporte;

/**
 * A column of the report as the format was configured. `limit` (Valor límite)
 * only says whether the column is a main one: its amount is never compared.
 */
final readonly class ColumnaReporte
{
    public function __construct(public int $id, public string $name, public bool $isCalculated, public int $limit, public bool $isVisible)
    {
    }
}
