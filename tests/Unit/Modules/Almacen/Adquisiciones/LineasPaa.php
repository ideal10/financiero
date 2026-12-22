<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use Modules\Almacen\Adquisiciones\LineaPaa;

/**
 * A line of a bulk load with nothing to correct, and variations of it.
 */
trait LineasPaa
{
    /**
     * @param  array<string, mixed>  $changes  keys of LineaPaa::toArray()
     */
    private static function linea(array $changes = []): LineaPaa
    {
        return LineaPaa::fromInput([
            'row' => 22, 'codes' => '80111701', 'description' => 'Contador del municipio', 'month' => '1', 'month_text' => 'Enero', 'months' => 12, 'days' => 0,
            'duration_text' => '12 meses', 'method' => '12', 'method_text' => 'CONTRATACION_DIRECTA', 'source' => '1', 'source_text' => 'Recursos propios',
            'total' => 66000000, 'current_year' => 66000000, 'future_years' => 'No', 'future_status' => 'NA', 'responsible' => 'Ana Ruiz-Hacienda',
            ...$changes,
        ]);
    }
}
