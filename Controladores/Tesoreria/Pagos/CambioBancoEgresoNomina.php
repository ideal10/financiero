<?php

use App\Treasury\BankChange\DisbursementBook;

require_once __DIR__.'/CambioBancoEgreso.php';

/**
 * Tesorería > Cambio de banco > Modificar banco egreso nómina: the same
 * screens as CambioBancoEgreso, over the payroll disbursements
 * (`tesoegresosnomina`). Replaces teso-buscaegresonominabanco.php and
 * teso-egresonominabancover.php.
 */
class CambioBancoEgresoNomina extends CambioBancoEgreso
{
    protected const DisbursementBook BOOK = DisbursementBook::Payroll;

    protected const string SEARCH_URL = '/tesoreria/cambio-banco/egresos-nomina/buscar';

    protected const string VIEW_URL = '/tesoreria/cambio-banco/egresos-nomina/ver/';

    protected const string TITLE = 'Modificar banco egreso nómina';
}
