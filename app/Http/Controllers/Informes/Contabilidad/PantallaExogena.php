<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Http\Controllers\Informes\PantallaInformeStylebook;

/**
 * The menu option of the exogenous information screens.
 */
trait PantallaExogena
{
    use PantallaInformeStylebook;

    private const string OPTION = 'informes/contabilidad/informacion-exogena';

    private const string LEGACY_OPTION = 'cont-parametrosexogena';

    private const string BASE_URL = '/informes/contabilidad/informacion-exogena';

    private const string SCRIPTS = 'Informes/Contabilidad/Exogena/';
}
