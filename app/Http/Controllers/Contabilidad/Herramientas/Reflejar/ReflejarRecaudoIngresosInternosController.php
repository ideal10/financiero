<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\Reflejar;

use Modules\Tesoreria\IngresosInternos\OrigenIngreso;

/**
 * Reflejar documentos > Recaudo de ingresos internos.
 */
class ReflejarRecaudoIngresosInternosController extends ReflejarRecaudoIngresoController
{
    protected const OrigenIngreso ORIGIN = OrigenIngreso::Internos;

    protected const string BASE_URL = '/contabilidad/herramientas/comprobante-ingresos-internos/';

    protected const string TITLE = 'Reflejar comprobante de ingresos internos';
}
