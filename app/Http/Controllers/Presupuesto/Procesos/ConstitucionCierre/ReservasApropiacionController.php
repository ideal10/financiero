<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Procesos\ConstitucionCierre;

use Modules\Presupuesto\ConstitucionCierre\TipoConstitucion;

/**
 * Presupuesto > Procesos > Constitución cierre presupuestal > Reservas de apropiación.
 */
final class ReservasApropiacionController extends ConstitucionCierreController
{
    protected function tipo(): TipoConstitucion
    {
        return TipoConstitucion::Reservas;
    }

    protected function ruta(): string
    {
        return 'presupuesto/procesos/constitucion-cierre/reservas-apropiacion/';
    }
}
