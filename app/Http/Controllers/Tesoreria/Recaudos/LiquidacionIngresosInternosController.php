<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use Modules\Tesoreria\IngresosInternos\OrigenIngreso;

/**
 * Tesorería > Liquidaciones > Liquidación de ingresos internos.
 */
class LiquidacionIngresosInternosController extends LiquidacionIngresoController
{
    protected const OrigenIngreso ORIGIN = OrigenIngreso::Internos;

    protected const string OPTION = 'tesoreria/liquidaciones/ingresos-internos/crear';

    protected const string BASE_URL = '/tesoreria/liquidaciones/ingresos-internos/';

    protected const string TITLE = 'Liquidación de ingresos internos';

    public function __construct()
    {
        parent::__construct();
        $this->middleware('menu:tesoreria/liquidaciones/ingresos-internos/crear');
    }
}
