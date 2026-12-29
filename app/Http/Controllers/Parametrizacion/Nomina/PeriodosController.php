<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Nomina;

use Modules\GestionHumana\ListaNomina\ListaNomina;

/**
 * Parametrización > Nómina > Periodos: cada cuántos días se paga un contrato.
 */
class PeriodosController extends ListaNominaController
{
    protected const string RUTA = 'parametrizacion/nomina/periodos';

    protected const string TITULO = 'Periodos';

    protected const string SCRIPT = 'periodos.js';

    protected const ListaNomina LISTA = ListaNomina::Periodos;

    protected const string AYUDA_BUSCAR = 'Son los periodos de pago que se escogen en cada contrato. Abra uno con doble clic o con el lápiz; allí se inactiva o reactiva.';

    protected const string AYUDA_FORMULARIO = 'Los días dividen el salario para saber cuánto vale uno. Cambiarlos afecta las liquidaciones nuevas de los contratos que tienen este periodo.';
}
