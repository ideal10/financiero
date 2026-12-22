<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Procesos\ConstitucionCierre;

use Modules\Presupuesto\ConstitucionCierre\TipoConstitucion;

/**
 * Presupuesto > Procesos > Constitución cierre presupuestal > Cuentas por pagar.
 */
final class CuentasPorPagarController extends ConstitucionCierreController
{
    protected function tipo(): TipoConstitucion
    {
        return TipoConstitucion::CuentasPorPagar;
    }

    protected function ruta(): string
    {
        return 'presupuesto/procesos/constitucion-cierre/cuentas-por-pagar/';
    }
}
