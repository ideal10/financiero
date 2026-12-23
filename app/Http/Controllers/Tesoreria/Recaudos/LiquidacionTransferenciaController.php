<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use Modules\Tesoreria\IngresosInternos\OrigenIngreso;

/**
 * Tesorería > Liquidaciones > Liquidación recaudo transferencia.
 */
class LiquidacionTransferenciaController extends LiquidacionIngresoController
{
    protected const OrigenIngreso ORIGIN = OrigenIngreso::Transferencia;

    protected const string OPTION = 'tesoreria/liquidaciones/transferencia/crear';

    protected const string BASE_URL = '/tesoreria/liquidaciones/transferencia/';

    protected const string TITLE = 'Liquidación recaudo transferencia';

    public function __construct()
    {
        parent::__construct();
        $this->middleware('menu:tesoreria/liquidaciones/transferencia/crear');
    }
}
