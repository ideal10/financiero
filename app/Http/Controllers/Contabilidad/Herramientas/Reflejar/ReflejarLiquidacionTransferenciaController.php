<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\Reflejar;

use Modules\Tesoreria\IngresosInternos\OrigenIngreso;

/**
 * Reflejar documentos > Liquidación recaudo transferencia.
 */
class ReflejarLiquidacionTransferenciaController extends ReflejarLiquidacionIngresoController
{
    protected const OrigenIngreso ORIGIN = OrigenIngreso::Transferencia;

    protected const string BASE_URL = '/contabilidad/herramientas/liquidacion-transferencia/';

    protected const string TITLE = 'Reflejar liquidación recaudo transferencia';
}
