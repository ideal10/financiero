<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Nomina;

use Modules\GestionHumana\ListaNomina\ListaNomina;

/**
 * Parametrización > Nómina > Horas mensuales: las horas entre las que se divide el
 * salario para pagar las extras. La que se usa se escoge en Parámetros.
 */
class HorasMensualesController extends ListaNominaController
{
    protected const string RUTA = 'parametrizacion/nomina/horas-mensuales';

    protected const string TITULO = 'Horas mensuales';

    protected const string SCRIPT = 'horas_mensuales.js';

    protected const ListaNomina LISTA = ListaNomina::HorasMensuales;

    protected const string AYUDA_BUSCAR = 'Son las horas entre las que se divide el salario para pagar las horas extras. Las que se usan son las escogidas en Parámetros de nómina. Abra una con doble clic o con el lápiz.';

    protected const string AYUDA_FORMULARIO = 'Se usan solo si están escogidas en Parámetros de nómina. Las preliquidaciones guardadas no cambian, salvo que las abra y las vuelva a guardar.';
}
