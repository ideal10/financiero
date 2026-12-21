<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Herramientas\SeleccionCuentas;

use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;

/**
 * Presupuesto > Herramientas > Catálogo de cuentas de ingresos para uso de la
 * entidad (ver SeleccionCuentasController).
 */
final class SeleccionCuentasIngresosController extends SeleccionCuentasController
{
    protected function catalogo(): CatalogoPresupuestal
    {
        return CatalogoPresupuestal::Ingresos;
    }
}
