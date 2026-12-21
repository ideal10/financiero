<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Herramientas\SeleccionCuentas;

use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;

/**
 * Presupuesto > Herramientas > Catálogo de cuentas de gastos para uso de la
 * entidad (ver SeleccionCuentasController).
 */
final class SeleccionCuentasGastosController extends SeleccionCuentasController
{
    protected function catalogo(): CatalogoPresupuestal
    {
        return CatalogoPresupuestal::Gastos;
    }
}
