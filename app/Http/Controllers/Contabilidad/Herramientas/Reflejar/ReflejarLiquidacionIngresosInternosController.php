<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\Reflejar;

use Modules\Tesoreria\IngresosInternos\OrigenIngreso;

/**
 * Reflejar documentos > Liquidación de ingresos internos.
 */
class ReflejarLiquidacionIngresosInternosController extends ReflejarLiquidacionIngresoController
{
    protected const OrigenIngreso ORIGIN = OrigenIngreso::Internos;

    protected const string BASE_URL = '/contabilidad/herramientas/liquidacion-ingresos-internos/';

    protected const string TITLE = 'Reflejar liquidación de ingresos internos';
}
