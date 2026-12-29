<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Planeacion;

use App\Http\Controllers\Parametrizacion\PantallaParametroController;

/**
 * Las pantallas de Parametrización > Planeación. La lógica de cada una está
 * en Modules\Planeacion.
 */
abstract class PantallaPlaneacionController extends PantallaParametroController
{
    protected const string CARPETA = 'Planeacion';
}
