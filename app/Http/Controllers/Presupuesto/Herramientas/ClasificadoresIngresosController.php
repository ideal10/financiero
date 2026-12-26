<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Herramientas;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Clasificador\RubrosClasificables;
use Modules\Presupuesto\Clasificador\TipoClasificador;
use Modules\Presupuesto\ClasificadorIngresos\RubrosIngresos;

/**
 * Clasificadores de ingresos: grupos de rubros de la ejecución de ingresos con
 * que se filtran sus reportes (ver docs/es/presupuesto/clasificadores-ingresos.md).
 */
class ClasificadoresIngresosController extends ClasificadoresController
{
    protected function tipo(): TipoClasificador
    {
        return TipoClasificador::Ingresos;
    }

    protected function rubrosClasificables(Connection $db, array $bases): RubrosClasificables
    {
        return new RubrosIngresos($db, $bases);
    }

    protected function textos(): array
    {
        return [
            'rubros' => 'la ejecución de ingresos',
            'reportes' => 'la ejecución de ingresos por dependencia',
            'fuente_en_nombre' => false,
        ];
    }
}
