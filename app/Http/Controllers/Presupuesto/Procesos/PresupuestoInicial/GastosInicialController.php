<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial;

use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;

/**
 * Inicial de gastos de funcionamiento y servicio de la deuda: la captura
 * común (CapturaInicialController), sin atributos.
 */
final class GastosInicialController extends CapturaInicialController
{
    protected function catalogo(): CatalogoPresupuestal
    {
        return CatalogoPresupuestal::Gastos;
    }
}
