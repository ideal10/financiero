<?php

namespace App\Http\Controllers\Tesoreria\Pagos;

use Modules\Tesoreria\CambioBanco\TipoEgreso;

/**
 * Tesorería > Cambio de banco > Modificar banco egreso nómina: the same
 * screens as CambioBancoEgreso, over the payroll disbursements
 * (`tesoegresosnomina`). Replaces teso-buscaegresonominabanco.php and
 * teso-egresonominabancover.php.
 */
class CambioBancoEgresoNominaController extends CambioBancoEgresoController
{
    protected const TipoEgreso BOOK = TipoEgreso::Payroll;

    protected const string SEARCH_URL = '/tesoreria/cambio-banco/egresos-nomina/buscar';

    protected const string VIEW_URL = '/tesoreria/cambio-banco/egresos-nomina/ver/';

    protected const string TITLE = 'Modificar banco egreso nómina';
}
