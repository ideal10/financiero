<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use Modules\Tesoreria\IngresosInternos\OrigenIngreso;

/**
 * Tesorería > Recaudo > Recaudo de ingresos internos.
 */
class RecaudoIngresosInternosController extends RecaudoIngresoController
{
    protected const OrigenIngreso ORIGIN = OrigenIngreso::Internos;

    protected const string OPTION = 'tesoreria/recaudos/ingresos-internos/crear';

    protected const string BASE_URL = '/tesoreria/recaudos/ingresos-internos/';

    protected const string TITLE = 'Recaudo de ingresos internos';

    public function __construct()
    {
        parent::__construct();
        $this->middleware('menu:tesoreria/recaudos/ingresos-internos/crear');
    }
}
