<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use Modules\Tesoreria\IngresosInternos\OrigenIngreso;

/**
 * Tesorería > Recaudo > Recaudo de transferencia.
 */
class RecaudoTransferenciaController extends RecaudoIngresoController
{
    protected const OrigenIngreso ORIGIN = OrigenIngreso::Transferencia;

    protected const string OPTION = 'tesoreria/recaudos/transferencia/crear';

    protected const string BASE_URL = '/tesoreria/recaudos/transferencia/';

    protected const string TITLE = 'Recaudo de transferencia';

    public function __construct()
    {
        parent::__construct();
        $this->middleware('menu:tesoreria/recaudos/transferencia/crear');
    }
}
