<?php
namespace App\Http\Controllers\Tesoreria\Pagos;


use App\Treasury\BankChange\DisbursementBook;


/**
 * Tesorería > Cambio de banco > Modificar banco egreso nómina: the same
 * screens as CambioBancoEgreso, over the payroll disbursements
 * (`tesoegresosnomina`). Replaces teso-buscaegresonominabanco.php and
 * teso-egresonominabancover.php.
 */
class CambioBancoEgresoNominaController extends CambioBancoEgresoController
{
    protected const DisbursementBook BOOK = DisbursementBook::Payroll;

    protected const string SEARCH_URL = '/tesoreria/cambio-banco/egresos-nomina/buscar';

    protected const string VIEW_URL = '/tesoreria/cambio-banco/egresos-nomina/ver/';

    protected const string TITLE = 'Modificar banco egreso nómina';
}
