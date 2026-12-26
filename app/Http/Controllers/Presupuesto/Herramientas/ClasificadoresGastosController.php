<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Herramientas;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Clasificador\RubrosClasificables;
use Modules\Presupuesto\Clasificador\TipoClasificador;
use Modules\Presupuesto\ClasificadorGastos\RubrosGastos;

/**
 * Clasificadores de gastos: grupos de rubros de la ejecución de gastos por
 * dependencia con que se filtra cualquiera de las ejecuciones de gastos (ver
 * docs/es/presupuesto/clasificadores-gastos.md).
 */
class ClasificadoresGastosController extends ClasificadoresController
{
    protected function tipo(): TipoClasificador
    {
        return TipoClasificador::Gastos;
    }

    protected function rubrosClasificables(Connection $db, array $bases): RubrosClasificables
    {
        return new RubrosGastos($db, $bases);
    }

    protected function textos(): array
    {
        return [
            'rubros' => 'la ejecución de gastos por dependencia',
            'reportes' => 'las ejecuciones de gastos',
            'fuente_en_nombre' => true,
        ];
    }
}
