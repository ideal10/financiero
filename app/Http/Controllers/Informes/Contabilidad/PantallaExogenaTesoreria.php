<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Http\Controllers\Informes\PantallaInforme;

/**
 * The menu option of the exogenous information built from the Treasury documents.
 */
trait PantallaExogenaTesoreria
{
    use PantallaInforme;

    private const string OPTION = 'informes/contabilidad/exogena-tesoreria';

    private const string LEGACY_OPTION = 'teso-gestionexogena';

    private const string BASE_URL = '/informes/contabilidad/exogena-tesoreria';

    private const string VIEWS = 'Informes/Contabilidad/ExogenaTesoreria/';
}
