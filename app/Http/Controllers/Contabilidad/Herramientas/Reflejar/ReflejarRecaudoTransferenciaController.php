<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\Reflejar;

use Modules\Tesoreria\IngresosInternos\OrigenIngreso;

/**
 * Reflejar documentos > Recaudo de transferencia.
 */
class ReflejarRecaudoTransferenciaController extends ReflejarRecaudoIngresoController
{
    protected const OrigenIngreso ORIGIN = OrigenIngreso::Transferencia;

    protected const string BASE_URL = '/contabilidad/herramientas/comprobante-transferencia/';

    protected const string TITLE = 'Reflejar comprobante de transferencia';
}
